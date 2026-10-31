"""Offline checks: draft-only writes, SKU reuse, media resume, missing inputs."""
import contextlib
import copy
import importlib.util
import io
import json
from pathlib import Path
import tempfile
import unittest
from unittest.mock import patch

spec = importlib.util.spec_from_file_location('uploader', Path(__file__).resolve().parents[1] / 'tools/dang_san_pham.py')
uploader = importlib.util.module_from_spec(spec)
spec.loader.exec_module(uploader)


class FakeAPI:
    def __init__(self):
        self.product = None
        self.uploads = 0
        self.writes = []

    def collection(self, path):
        return [{'id': 460, 'name': 'Linh kiện máy in'}]

    def call(self, path, method='GET', data=None, kind='wc', headers=None):
        if method != 'GET':
            self.writes.append((path, method, data))
        if path == '/wp-json/':
            return {'namespaces': ['yoast/v1']}
        if '/users/me' in path:
            return {'id': 1}
        if path == '/wp-json/wp/v2/media':
            self.uploads += 1
            return {'id': self.uploads, 'source_url': f'https://thanhduc.vn/{self.uploads}.jpg'}
        if '/media/' in path:
            return {'id': int(path.rsplit('/', 1)[1]), **(data or {})}
        if method in ['POST', 'PUT']:
            self.product = {'id': 101, **copy.deepcopy(data)}
            return self.product
        if 'sku=' in path:
            return [self.product] if self.product else []
        if path.endswith('/101'):
            return self.product
        return []


class UploadTests(unittest.TestCase):
    def fixture(self, folder):
        from PIL import Image
        template = Path(__file__).resolve().parents[1] / 'products/khay-giay-hp-402-4103/product.json'
        p = json.loads(template.read_text())
        p.update(short_description='<p>Mô tả đã duyệt</p>', description='<h2>Nội dung</h2><p>Đã duyệt</p>')
        p['seo'].update(title='Tiêu đề SEO', description='Mô tả SEO')
        for image in p['images']:
            Image.new('RGB', (1600, 1000), 'white').save(folder / image['file'])
        (folder / 'product.json').write_text(json.dumps(p))

    def test_create_then_update_resumes_media_and_keeps_draft(self):
        with tempfile.TemporaryDirectory() as directory:
            folder = Path(directory)
            self.fixture(folder)
            api = FakeAPI()
            with patch.object(uploader, 'API', return_value=api), contextlib.redirect_stdout(io.StringIO()):
                uploader.run(folder)
                uploader.run(folder)
            self.assertEqual(api.uploads, 6)
            writes = [(method, body) for path, method, body in api.writes if '/wc/v3/products' in path]
            self.assertEqual([method for method, _ in writes], ['POST', 'PUT'])
            for _, body in writes:
                self.assertEqual(body['status'], 'draft')
                self.assertEqual(body['regular_price'], '')
                self.assertEqual(body['sale_price'], '')
                self.assertFalse(body['manage_stock'])
                self.assertEqual(body['categories'], [{'id': 460}])
                self.assertEqual(len(body['images']), 6)
                self.assertIn('_yoast_wpseo_focuskw', [m['key'] for m in body['meta_data']])

    def test_missing_original_stops_before_writes(self):
        with tempfile.TemporaryDirectory() as directory:
            folder = Path(directory)
            self.fixture(folder)
            (folder / 'khay-giay-hp-402-4103-thuc-te-3.jpg').unlink()
            api = FakeAPI()
            with patch.object(uploader, 'API', return_value=api), self.assertRaisesRegex(ValueError, 'Thiếu ảnh'):
                uploader.run(folder)
            self.assertEqual(api.writes, [])

    def test_published_sku_stops_before_uploads(self):
        with tempfile.TemporaryDirectory() as directory:
            folder = Path(directory)
            self.fixture(folder)
            api = FakeAPI()
            api.product = {'id': 101, 'status': 'publish'}
            with patch.object(uploader, 'API', return_value=api), self.assertRaisesRegex(ValueError, 'không ở trạng thái nháp'):
                uploader.run(folder)
            self.assertEqual(api.writes, [])


if __name__ == '__main__':
    unittest.main()
