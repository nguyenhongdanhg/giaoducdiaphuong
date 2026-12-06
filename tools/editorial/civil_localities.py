"""Refresh the published locality notes without rewriting the source articles."""
import json
import re
from pathlib import Path

from lxml import etree, html

base = Path(__file__).resolve().parents[2]
folder = base / 'public/tham-khao/nep-song-van-minh'
catalog_path = folder / 'catalog.json'
catalog = json.loads(catalog_path.read_text())
administrative = json.loads((base / 'inc/administrative_2025.json').read_text())
source = administrative['source']
province_source = 'https://vbpl.moj.gov.vn/thanhphohochiminh/Pages/vbpq-toanvan.aspx?ItemID=179501'
targets = {record['clause']: record['target'] for record in administrative['records']}
targets[112] = 'xã Quảng Nguyên'

# Use unambiguous names across the collection; other terms are scoped to individual articles.
changed = {
    'xã Đạo Đức': 76, 'xã Phố Là': 47, 'xã Tân Bắc': 91,
    'xã Du Tiến': 59, 'xã Hố Quáng Phìn': 48, 'xã Phố Cáo': 47,
    'xã Sính Lủng': 46, 'xã Túng Sán': 95, 'thị trấn Cốc Pài': 101,
    'xã Lũng Chinh': 49,
}
by_article = {
    '777': {'xã Phú Linh': 73},
    '789': {'thị trấn Mèo Vạc': 51, 'Cán Chu Phìn, Lũng Pù và Khâu Vai': 52},
    '793': {'xã Lũng Cú': 44},
    '802': {'xã Bản Díu': 100, 'xã Bản Phùng': 98, 'xã Bản Máy': 98},
    '806': {'xã Tát Ngà': 54},
    '922': {'xã Sủng Máng': 49},
    '1233': {'xã Quảng Nguyên': 112, 'xã Xín Mần': 100},
    '1244': {'xã Tân Quang': 78, 'xã Đường Hồng': 67, 'xã Nấm Dẩn': 102, 'xã Hồ Thầu': 93},
}
# Anchor notes after an entire old address, or after the exact wording of the source.
anchors = {
    ('591', 'xã Tân Bắc'): 'xã Tân Bắc, huyện Quang Bình, tỉnh Hà Giang',
    ('789', 'thị trấn Mèo Vạc'): 'thị trấn Mèo Vạc huyện Mèo Vạc',
    ('789', 'Cán Chu Phìn, Lũng Pù và Khâu Vai'): 'Cán Chu Phìn, Lũng Pù đến với Khâu Vai',
    ('793', 'xã Lũng Cú'): 'xã Lũng Cú, huyện Đồng Văn, tỉnh Hà Giang',
    ('796', 'xã Phố Là'): 'xã Phố Là, huyện Đồng Văn, tỉnh Hà Giang',
    ('799', 'xã Phố Là'): 'xã Phố Là, huyện Đồng Văn, tỉnh Hà Giang',
    ('802', 'xã Bản Díu'): 'bản Díu (huyện Xín Mần)',
    ('802', 'xã Bản Phùng'): 'bản Phùng (huyện Hoàng Su Phì)',
    ('802', 'xã Bản Máy'): 'bản Máy (cũng thuộc huyện Hoàng Su Phì)',
    ('806', 'xã Tát Ngà'): 'xã Tát Ngà, huyện Mèo Vạc, tỉnh Hà Giang',
    ('922', 'xã Sủng Máng'): 'xã Sủng Máng, huyện Mèo Vạc',
    ('922', 'xã Túng Sán'): 'xã Túng Sán, huyện Hoàng Su Phì',
    ('1244', 'xã Tân Quang'): 'xã Tân Quang, huyện Bắc Quang, tỉnh Hà Giang',
    ('1244', 'xã Đường Hồng'): 'xã Đường Hồng, huyện Bắc Mê',
    ('1244', 'xã Lũng Chinh'): 'xã Lũng Chinh, huyện Mèo Vạc',
}
districts = (
    'Xín Mần', 'Đồng Văn', 'Mèo Vạc', 'Yên Minh', 'Quang Bình', 'Bắc Quang',
    'Bắc Mê', 'Hoàng Su Phì', 'Vị Xuyên', 'Quản Bạ',
)
listed_districts = {
    '493': ('Mèo Vạc', 'Hoàng Su Phì', 'Đồng Văn', 'Yên Minh', 'Xín Mần', 'Quản Bạ', 'Quang Bình'),
    '810': ('Quang Bình', 'Bắc Quang', 'Vị Xuyên'),
}
descriptions = {
    '588': 'Tư liệu giới thiệu về các dân tộc, lễ hội và hoạt động bảo tồn văn hóa ở địa bàn tỉnh Hà Giang trước sáp nhập, nay thuộc tỉnh Tuyên Quang.',
    '578': 'Giới thiệu một số lễ hội truyền thống của đồng bào các dân tộc ở địa bàn tỉnh Hà Giang trước sáp nhập, nay thuộc tỉnh Tuyên Quang.',
    '591': 'Lễ hội truyền thống của người Pà Thẻn tại thôn My Bắc, nay thuộc xã Tân Trịnh, tỉnh Tuyên Quang.',
    '773': 'Lễ hội đầu năm của người Mông ở vùng Hà Giang, nay thuộc tỉnh Tuyên Quang.',
    '777': 'Lễ xuống đồng của người Tày, Nùng. Bài giới thiệu lễ hội chùa Bình Lâm ở xã Phú Linh và chùa Sùng Khánh ở xã Vị Xuyên, tỉnh Tuyên Quang.',
    '789': 'Chợ tình, còn gọi là chợ Phong lưu, tại xã Khâu Vai, tỉnh Tuyên Quang.',
    '793': 'Phong tục đón Tết của người Lô Lô và lễ cúng tổ tiên tại làng Lô Lô Chải, xã Lũng Cú, tỉnh Tuyên Quang.',
    '796': 'Lễ ra đồng của người Pu Péo tại thôn Chúng Chải, nay thuộc xã Phố Bảng, tỉnh Tuyên Quang.',
    '799': 'Lễ cúng thần rừng của người Pu Péo tại thôn Chúng Chải, nay thuộc xã Phố Bảng, tỉnh Tuyên Quang.',
    '802': 'Tết Khu Cù Tê của người La Chí ở địa bàn Bản Díu, Bản Phùng và Bản Máy trước đây, nay thuộc các xã Xín Mần và Bản Máy, tỉnh Tuyên Quang.',
    '806': 'Lễ hội múa trống dịp Tết Nguyên đán của người Giáy tại xã Tát Ngà, tỉnh Tuyên Quang.',
    '810': 'Tư liệu về truyền thống hôn nhân và nghi lễ cưới hỏi của các dân tộc ở vùng Hà Giang, nay thuộc tỉnh Tuyên Quang.',
    '936': 'Tư liệu về một số hủ tục trong sinh hoạt của đồng bào các dân tộc thiểu số ở địa bàn tỉnh Hà Giang trước sáp nhập.',
    '1244': 'Tư liệu về các cách làm trong công tác bài trừ hủ tục tại địa bàn tỉnh Hà Giang trước sáp nhập.',
}
historical_province = 'địa bàn tỉnh Hà Giang trước sáp nhập, nay thuộc tỉnh Tuyên Quang; tên cơ quan và số liệu trong tư liệu vẫn thuộc thời kỳ nguồn'
historical_district = 'địa bàn huyện trước sắp xếp, hiện gồm nhiều đơn vị hành chính cấp xã'


def locality_label(old, current, clause):
    if clause == 112:
        return 'vẫn là ' + current
    if clause == 52:
        return 'cả ba địa bàn nay thuộc ' + current
    return ('nay thuộc ' if current.startswith(old + ',') else 'nay là ') + current


def annotate_first(tree, term, label):
    for node in tree.xpath('.//text()'):
        parent = node.getparent()
        context = parent.getparent() if node.is_tail else parent
        if context is None or any(
            a.tag in {'a', 'summary', 'figcaption'}
            or 'civil-body-provenance' in a.get('class', '')
            or 'civil-locality' in a.get('class', '')
            for a in [context, *context.iterancestors()]
        ):
            continue
        value = str(node)
        match = re.search(r'(?<!\w)' + re.escape(term) + r'(?!\w)', value)
        if not match:
            continue
        prefix = value[max(0, match.start() - 80):match.start()]
        if re.search(r'(?:Trường|Công an|UBND|Ủy ban|Huyện ủy|huyện ủy|Ban Chỉ đạo)[^.!?]{0,70}$', prefix):
            continue
        note = etree.Element('em', {'class': 'civil-locality-note'})
        note.text = ' (' + label + ')'
        note.tail = value[match.end():]
        if node.is_tail:
            parent.tail = value[:match.end()]
            parent.addnext(note)
        else:
            parent.text = value[:match.end()]
            parent.insert(0, note)
        return True
    return False


audit = []
for item in catalog['items']:
    article_id = item['id']
    path = folder / item['body']
    tree = html.fragment_fromstring(path.read_text(), create_parent='div')
    for old in tree.xpath('.//*[contains(@class,"civil-locality-note") or contains(@class,"civil-locality-register")]'):
        old.drop_tree()

    visible = ' '.join(tree.xpath('.//text()[not(ancestor::*[contains(@class,"civil-body-provenance")])]'))
    notes = []
    for old, clause in (changed | by_article.get(article_id, {})).items():
        anchor = anchors.get((article_id, old), old)
        if anchor not in visible and old not in visible:
            continue
        new = targets[clause]
        current = new + ', tỉnh Tuyên Quang'
        inline = annotate_first(tree, anchor, locality_label(old, current, clause))
        notes.append({'old': old, 'current': current, 'clause': clause, 'kind': 'commune', 'inline': inline})

    for district in districts:
        term = 'huyện ' + district
        if re.search(r'\b' + re.escape(term) + r'(?!\w)', visible, re.I) or district in listed_districts.get(article_id, ()):
            notes.append({'old': term, 'current': historical_district, 'kind': 'former_district'})
    if re.search(r'\bthành phố Hà Giang\b', visible, re.I):
        notes.append({'old': 'thành phố Hà Giang', 'current': 'địa bàn thành phố trước sắp xếp, liên quan đến phường Hà Giang 1 và phường Hà Giang 2', 'kind': 'former_city', 'clauses': [110, 111]})
    if re.search(r'\bHà Giang\b', visible, re.I):
        notes.append({'old': 'Hà Giang', 'current': historical_province, 'kind': 'former_province'})

    # Introductions with a geographic scope in the first paragraphs of the source.
    if article_id in {'578', '588', '773', '777', '810'}:
        annotate_first(tree, 'Hà Giang', 'địa bàn tỉnh Hà Giang trước sáp nhập, nay thuộc tỉnh Tuyên Quang')

    item['locality_notes'] = notes
    if article_id in descriptions:
        item['description'] = descriptions[article_id]
    if notes:
        block = etree.SubElement(tree, 'details', {'class': 'civil-locality-register'})
        etree.SubElement(block, 'summary').text = 'Đối chiếu địa danh sau sắp xếp'
        listing = etree.SubElement(block, 'ul')
        for note in notes:
            li = etree.SubElement(listing, 'li')
            etree.SubElement(li, 'strong').text = note['old'] + ': '
            value = note['current']
            if note['kind'] == 'commune':
                value = locality_label(note['old'], value, note['clause'])
            etree.SubElement(li, 'em').text = value + '.'
            if note.get('clause'):
                etree.SubElement(li, 'small').text = f" Khoản {note['clause']}, Điều 1, Nghị quyết 1684/NQ-UBTVQH15."
        link = etree.SubElement(block, 'a', href=source, target='_blank', rel='noopener')
        link.text = 'Nghị quyết 1684/NQ-UBTVQH15 về sắp xếp cấp xã'
        if any(note['kind'] == 'former_province' for note in notes):
            link.tail = ' · '
            etree.SubElement(block, 'a', href=province_source, target='_blank', rel='noopener').text = 'Nghị quyết 202/2025/QH15 về sắp xếp cấp tỉnh'
        etree.SubElement(block, 'p').text = 'Tên di sản, cơ quan, văn bản và số liệu lịch sử được giữ theo thời kỳ của tài liệu.'

    path.write_text(''.join(html.tostring(child, encoding='unicode') for child in tree))
    audit.append({'id': article_id, 'locality_notes': notes, 'thumbnail_origin': item['thumbnail']['origin']})

catalog_path.write_text(json.dumps(catalog, ensure_ascii=False, indent=1) + '\n')
(base / 'docs/NEP_SONG_DIA_DANH.json').write_text(json.dumps({
    'checked_at': '2026-12-06',
    'source_url': source,
    'province_source_url': province_source,
    'rules': 'Chú thích địa bàn hiện nay theo từng ngữ cảnh. Tên cơ quan, tên di sản và địa bàn cấp huyện trong tư liệu giữ theo thời kỳ nguồn.',
    'articles': audit,
}, ensure_ascii=False, indent=2) + '\n')
