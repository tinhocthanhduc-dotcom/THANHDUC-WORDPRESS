#!/usr/bin/env python3
"""Upload an approved product folder to thanhduc.vn as a WooCommerce draft."""
import argparse
import base64
import io
import json
import os
from pathlib import Path
import re
import sys
import urllib.error
import urllib.parse
import urllib.request

SITE = 'https://thanhduc.vn'


def require(condition, message):
    if not condition:
        raise ValueError(message)


class API:
    def __init__(self):
        names = ['WC_CONSUMER_KEY', 'WC_CONSUMER_SECRET', 'WP_APP_PASSWORD']
        missing = [k for k in names if not os.environ.get(k)]
        username = os.environ.get('WP_USERNAME') or os.environ.get('WP_USER')
        if not username:
            missing.append('WP_USERNAME (hoặc WP_USER)')
        require(not missing, 'Thiếu biến: ' + ', '.join(missing))
        self.credentials = {
            'wc': (os.environ['WC_CONSUMER_KEY'], os.environ['WC_CONSUMER_SECRET']),
            'wp': (username, os.environ['WP_APP_PASSWORD']),
        }

    def call(self, path, method='GET', data=None, kind='wc', headers=None):
        h = {'User-Agent': 'ThanhDucProductUploader/1.0', 'Accept': 'application/json'}
        if kind:
            auth = base64.b64encode(':'.join(self.credentials[kind]).encode()).decode()
            h['Authorization'] = 'Basic ' + auth
        if isinstance(data, dict):
            data = json.dumps(data, ensure_ascii=False).encode()
            h['Content-Type'] = 'application/json'
        h.update(headers or {})
        request = urllib.request.Request(SITE + path, data=data, method=method, headers=h)
        # Never forward Authorization to a different host or follow write redirects.
        class NoRedirect(urllib.request.HTTPRedirectHandler):
            def redirect_request(self, req, fp, code, msg, headers, newurl):
                return None
        try:
            with urllib.request.build_opener(NoRedirect).open(request, timeout=60) as response:
                return json.load(response)
        except urllib.error.HTTPError as error:
            raise RuntimeError(f'{method} {path.split("?")[0]}: HTTP {error.code}; '
                               'kiểm tra quyền API/firewall trước khi thử lại') from None

    def collection(self, path):
        result = []
        for page in range(1, 1001):
            separator = '&' if '?' in path else '?'
            batch = self.call(f'{path}{separator}per_page=100&page={page}')
            result.extend(batch)
            if len(batch) < 100:
                return result
        raise ValueError('Danh sách quá lớn; chưa xác định đầy đủ danh mục')


def validate(folder):
    p = json.loads((folder / 'product.json').read_text())
    require(p.get('site') == SITE, 'Site phải là https://thanhduc.vn')
    for field in ['name', 'slug', 'sku', 'category', 'short_description', 'description']:
        require(isinstance(p.get(field), str) and p[field].strip(), f'Thiếu {field}')
    require(re.fullmatch(r'[a-z0-9]+(?:-[a-z0-9]+)*', p['slug']), 'Slug không hợp lệ')
    require(p.get('regular_price', '') == '', 'Quy trình này chỉ cho giá trống')
    seo = p.get('seo', {})
    for field in ['title', 'description', 'focus_keyword']:
        require(isinstance(seo.get(field), str) and seo[field].strip(), f'Thiếu SEO {field}')
    require(seo.get('plugin', 'auto') in ['auto', 'yoast', 'rank_math'], 'SEO plugin không hợp lệ')
    images = p.get('images', [])
    require(images and images[0].get('role') == 'featured', 'Ảnh đầu phải là featured')
    require(sum(i.get('role') == 'original' for i in images) >= 3, 'Cần ít nhất 3 ảnh gốc')
    require({'banner', 'models'} <= {i.get('role') for i in images}, 'Thiếu banner hoặc ảnh model')
    require(len({i['file'] for i in images}) == len(images), 'Tên ảnh bị trùng')
    for image in images:
        file = image['file']
        require(re.fullmatch(r'[a-z0-9-]+\.(jpg|jpeg|png|webp)', file), f'Tên ảnh không hợp lệ: {file}')
        require((folder / file).is_file(), f'Thiếu ảnh: {file}')
        require(isinstance(image.get('alt'), str) and image['alt'].strip(), f'Thiếu alt: {file}')
        if image['role'] == 'original':
            require('ảnh thực tế' in image['alt'].lower(), f'Alt ảnh gốc phải ghi ảnh thực tế: {file}')
    return p


def prepare(folder, images):
    try:
        from PIL import Image, ImageOps
    except ImportError:
        raise ValueError('Cần Pillow: python3 -m pip install Pillow') from None
    result = []
    for item in images:
        with Image.open(folder / item['file']) as source:
            image = ImageOps.exif_transpose(source).convert('RGBA')
            require(max(image.size) >= 1000, f'Ảnh quá nhỏ: {item["file"]}')
            image.thumbnail((1200, 1200), Image.Resampling.LANCZOS)
            background = Image.new('RGB', image.size, 'white')
            background.paste(image, mask=image.getchannel('A'))
            for quality in range(90, 19, -5):
                buffer = io.BytesIO()
                background.save(buffer, format='JPEG', quality=quality, optimize=True)
                if buffer.tell() < 300_000:
                    break
            require(buffer.tell() < 300_000, f'Không nén được dưới 300KB: {item["file"]}')
            result.append((Path(item['file']).stem + '.jpg', buffer.getvalue()))
    require(len({name for name, _ in result}) == len(result), 'Tên ảnh sau nén bị trùng')
    return result


def run(folder, check=False):
    api = API()  # Missing secrets stop before any work or network call.
    product = validate(folder)
    prepared = prepare(folder, product['images'])  # Validate all images before any writes.
    if check:
        print('Đầu vào hợp lệ; chưa gọi API hoặc ghi dữ liệu.')
        return
    api.call('/wp-json/wc/v3/products?per_page=1')
    api.call('/wp-json/wp/v2/users/me?context=edit', kind='wp')
    namespaces = api.call('/wp-json/', kind=None).get('namespaces', [])
    detected = set()
    for namespace in namespaces:
        if 'yoast' in namespace.lower():
            detected.add('yoast')
        if 'rankmath' in namespace.lower() or 'rank-math' in namespace.lower():
            detected.add('rank_math')
    require(len(detected) == 1, 'Không xác định duy nhất được plugin SEO đang hoạt động')
    plugin = detected.pop()
    require(product['seo'].get('plugin', 'auto') in ['auto', plugin], 'Plugin SEO không khớp website')
    categories = api.collection('/wp-json/wc/v3/products/categories')
    matches = [c for c in categories if c['name'].casefold() == product['category'].casefold()]
    require(len(matches) == 1, 'Không tìm được duy nhất danh mục sẵn có; không tự tạo mới')
    sku_path = '/wp-json/wc/v3/products?' + urllib.parse.urlencode({'sku': product['sku']})

    def existing_product():
        existing = api.call(sku_path)
        require(len(existing) <= 1, 'Có nhiều sản phẩm cùng SKU')
        require(not existing or existing[0]['status'] == 'draft', 'SKU có sẵn không ở trạng thái nháp; dừng')
        return existing

    existing_product()
    state_path = folder / '.upload-state.json'
    state = json.loads(state_path.read_text()) if state_path.exists() else {'images': {}}

    def save():
        temporary = state_path.with_suffix('.tmp')
        temporary.write_text(json.dumps(state, ensure_ascii=False, indent=2) + '\n')
        temporary.replace(state_path)

    ids = []
    for item, (filename, body) in zip(product['images'], prepared):
        saved = state['images'].get(item['file'])
        if saved:
            media = api.call(f'/wp-json/wp/v2/media/{saved["id"]}', kind='wp')
        else:
            media = api.call('/wp-json/wp/v2/media', 'POST', body, kind='wp', headers={
                'Content-Type': 'image/jpeg', 'Content-Disposition': f'attachment; filename="{filename}"'})
            state['images'][item['file']] = {'id': media['id'], 'url': media['source_url']}
            save()  # Record successful upload before attempting alt update.
        media = api.call(f'/wp-json/wp/v2/media/{media["id"]}', 'POST', {
            'alt_text': item['alt'], 'title': Path(filename).stem}, kind='wp')
        require(media.get('alt_text') == item['alt'], 'Alt text chưa được lưu')
        ids.append({'id': media['id']})
    keys = (['rank_math_title', 'rank_math_description', 'rank_math_focus_keyword']
            if plugin == 'rank_math' else ['_yoast_wpseo_title', '_yoast_wpseo_metadesc', '_yoast_wpseo_focuskw'])
    metadata = [{'key': k, 'value': product['seo'][field]}
                for k, field in zip(keys, ['title', 'description', 'focus_keyword'])]
    payload = {key: product[key] for key in ['name', 'slug', 'sku', 'description', 'short_description']}
    payload.update(status='draft', type='simple', regular_price='', sale_price='',
                   manage_stock=False, stock_status='instock',
                   categories=[{'id': matches[0]['id']}], images=ids, meta_data=metadata)
    existing = existing_product()
    path = '/wp-json/wc/v3/products' + (f'/{existing[0]["id"]}' if existing else '')
    result = api.call(path, 'PUT' if existing else 'POST', payload)
    state.update(product_id=result['id'], edit_url=f'{SITE}/wp-admin/post.php?post={result["id"]}&action=edit',
                 preview_url=f'{SITE}/?post_type=product&p={result["id"]}&preview=true')
    save()
    verified = api.call(f'/wp-json/wc/v3/products/{result["id"]}')
    require(verified['status'] == 'draft', 'Chưa xác nhận được trạng thái draft')
    require(verified.get('regular_price') == '' and verified.get('sale_price') == '', 'Giá chưa trống')
    require(verified.get('stock_status') == 'instock' and verified.get('manage_stock') is False, 'Sai tình trạng kho')
    require([i['id'] for i in verified['images']] == [i['id'] for i in ids], 'Thư viện ảnh chưa khớp')
    stored = {m['key']: m['value'] for m in verified.get('meta_data', [])}
    require(all(stored.get(m['key']) == m['value'] for m in metadata), 'Chưa xác nhận SEO được lưu; kiểm tra quyền meta API')
    print(json.dumps(state, ensure_ascii=False, indent=2))


if __name__ == '__main__':
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('folder', type=Path)
    parser.add_argument('--check', action='store_true')
    args = parser.parse_args()
    try:
        run(args.folder.resolve(), args.check)
    except (ValueError, RuntimeError, OSError, urllib.error.URLError) as error:
        # Report bounded errors, never response bodies or credential-bearing requests.
        print(f'DỪNG: {error}', file=sys.stderr)
        sys.exit(1)
