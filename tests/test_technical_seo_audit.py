import importlib.util
from pathlib import Path
import unittest

spec = importlib.util.spec_from_file_location('audit', Path(__file__).parents[1] / 'scripts/technical-seo-audit.py')
audit = importlib.util.module_from_spec(spec)
spec.loader.exec_module(audit)
URL = 'https://thanhduc.vn/'
VALID = '''<link href="https://thanhduc.vn/" rel="canonical">
<meta content="index, follow" name="robots"><h1>Title</h1>
<script type="application/ld+json">{"@type":"WebSite","name":"A &quot; B"}</script>'''


class AuditTests(unittest.TestCase):
    def test_valid_document(self):
        page, errors = audit.validate_page(VALID, URL)
        self.assertEqual(errors, [])
        self.assertEqual(page.schemas[0]['name'], 'A &quot; B')

    def test_broken_documents_fail(self):
        variants = [VALID.replace('rel="canonical"', ''),
                    VALID.replace(URL, URL + 'wrong/'),
                    VALID.replace('index, follow', 'noindex, follow'),
                    VALID.replace('<h1>Title</h1>', '<h1>A</h1><h1>B</h1>'),
                    VALID.replace('"@type":', 'broken:'),
                    VALID + '<link rel="canonical" href="https://thanhduc.vn/">']
        for document in variants:
            with self.subTest(document=document):
                self.assertTrue(audit.validate_page(document, URL)[1])

    def test_json_h1_strings_are_not_headings(self):
        page, _ = audit.validate_page(VALID.replace('A &quot; B', '<h1>Example</h1>'), URL)
        self.assertEqual(page.h1_count, 1)


if __name__ == '__main__':
    unittest.main()
