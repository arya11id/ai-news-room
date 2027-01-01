import json
import runpy
import tempfile
import unittest
from pathlib import Path


class MetricsTest(unittest.TestCase):
    def test_only_counts_survive(self):
        record = runpy.run_path(str(Path(__file__).with_name('metrics.py')))['record']
        with tempfile.TemporaryDirectory() as tmp:
            record.__globals__['ROOT'] = Path(tmp)
            record('radar-kategori', 0, 'ok', dict(prompt_tokens=10, completion_tokens=3, extra='private'), 1)
            record('fact-editorial', 0, 'limit', None, 1)
            log = next(Path(tmp).glob('*.jsonl'))
            self.assertEqual(log.stat().st_mode & 0o077, 0)
            self.assertNotIn('private', log.read_text())
            first, second = map(json.loads, log.read_text().splitlines())
            self.assertEqual(first[2:5], ['ok', 10, 3])
            self.assertEqual(second[2:5], ['limit', None, None])
            record('fact-editorial', 0, 'ok', None, 1, 'openrouter/openrouter/free')
            self.assertEqual(json.loads(log.read_text().splitlines()[-1])[7], 'openrouter')


if __name__ == '__main__':
    unittest.main()
