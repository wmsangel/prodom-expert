"""Проставляет в собранном sitemap_index.xml дату самого свежего lastmod каждой карты."""
import os
import re
import sys

out = sys.argv[1]
path = os.path.join(out, 'sitemap_index.xml')


def fix(m):
    child = os.path.join(out, m.group(1).rsplit('/', 1)[1])
    dates = re.findall(r'<lastmod>([\d-]+)</lastmod>', open(child, encoding='utf-8').read())
    if not dates:
        return m.group(0)
    return '<loc>%s</loc>%s<lastmod>%s</lastmod>' % (m.group(1), m.group(2), max(dates))


text = open(path, encoding='utf-8').read()
text = re.sub(r'<loc>([^<]+)</loc>(\s*)<lastmod>[^<]+</lastmod>', fix, text)
open(path, 'w', encoding='utf-8').write(text)
