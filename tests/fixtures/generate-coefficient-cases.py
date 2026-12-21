"""Regenerate the small, synthetic GEDCOM and its manual/automated expectations."""
from pathlib import Path
import json

root = Path(__file__).resolve().parent
people, families, cases = {}, {}, []
def person(xref, name=None, extra=''):
    people[xref] = {'name': name or xref + ' Synthetic', 'extra': extra, 'famc': [], 'fams': []}
    return xref
def fam(xref, father, mother, children, child_extra=None, famc_extra=None):
    child_extra, famc_extra = child_extra or {}, famc_extra or {}
    families[xref] = (father, mother, children, child_extra)
    for parent in (father, mother):
        if parent:
            people[parent]['fams'].append(xref)
    for child in children:
        people[child]['famc'].append((xref, famc_extra.get(child, '')))
def pair(title, a, b, value=None, status='complete', role='none'):
    cases.append(dict(title=title, proband=a, person=b, relationship=value, status=status, role=role))

# Ordinary relationships with unrelated founders and no inbreeding.
for x in ['BG1', 'BG2', 'BF', 'BU', 'BM', 'BUM', 'BHM', 'BP', 'BS', 'BH', 'BC', 'BOTHER', 'BCH']:
    person(x)
fam('BF0', 'BG1', 'BG2', ['BF', 'BU'])
fam('BF1', 'BF', 'BM', ['BP', 'BS'])
fam('BF2', 'BF', 'BHM', ['BH'])
fam('BF3', 'BU', 'BUM', ['BC'])
fam('BF4', 'BP', 'BOTHER', ['BCH'])
for title, a, b, r in [('Parent-child', 'BP', 'BF', .5), ('Full siblings', 'BP', 'BS', .5),
    ('Half siblings', 'BP', 'BH', .25), ('Uncle-nephew', 'BP', 'BU', .25),
    ('First cousins', 'BP', 'BC', .125), ('Own child', 'BP', 'BCH', .5)]:
    pair(title, a, b, r)

# Double first cousins.
for x in ['DG1', 'DG2', 'DG3', 'DG4', 'DA', 'DB', 'DC', 'DD', 'DX', 'DY']:
    person(x)
fam('DF0', 'DG1', 'DG2', ['DA', 'DB'])
fam('DF1', 'DG3', 'DG4', ['DC', 'DD'])
fam('DF2', 'DA', 'DC', ['DX'])
fam('DF3', 'DB', 'DD', ['DY'])
pair('Double first cousins', 'DX', 'DY', .25)

# One adopting parent, two alternative encodings, same biological mother.
for x in ['AF', 'AM', 'AX', 'AY', 'AZ']:
    person(x)
people['AY']['extra'] = '1 ADOP\n2 FAMC @AF0@\n3 ADOP HUSB'
fam('AF0', 'AF', 'AM', ['AX', 'AY', 'AZ'], child_extra={'AX': '2 _FREL Adopted\n2 _MREL Natural'},
    famc_extra={'AX': '2 PEDI adopted'})
pair('FREL/MREL biological mother', 'AX', 'AM', .5)
pair('FREL/MREL adoptive father', 'AX', 'AF', 0)
pair('ADOP HUSB biological mother', 'AY', 'AM', .5)
pair('ADOP HUSB adoptive father', 'AY', 'AF', 0)
pair('Maternal half siblings despite adoption', 'AX', 'AZ', .25)

# Ambiguous fathers; same mother is not duplicated, but no precise coefficient.
for x in ['QF1', 'QF2', 'QM', 'QCH']:
    person(x)
fam('QF0', 'QF1', 'QM', ['QCH'])
fam('QF3', 'QF2', 'QM', ['QCH'])
pair('Ambiguous father role', 'QCH', 'QM', status='incomplete_parentage')

# Deliberately erroneous ancestry cycle and a descendant.
for x in ['CY1', 'CY2', 'CY3']:
    person(x)
fam('CYF1', 'CY1', None, ['CY2', 'CY3'])
fam('CYF2', 'CY2', None, ['CY1'])
pair('Cycle endpoint', 'CY1', 'BG1', status='cyclic_parentage')
pair('Cycle descendant', 'CY3', 'BG1', status='cyclic_parentage')

# Private link, private adoption fact, and a private common ancestor.
for x in ['PF', 'PM', 'PC', 'PAC']:
    person(x)
people['PAC']['extra'] = '1 ADOP\n2 FAMC @PF0@\n3 ADOP HUSB\n2 RESN confidential'
fam('PF0', 'PF', 'PM', ['PC', 'PAC'], famc_extra={'PC': '2 RESN confidential'})
for role, value in [('none', 0), ('admin', .5)]:
    pair('Confidential FAMC ' + role, 'PC', 'PM', value, role=role)
    pair('Confidential ADOP ' + role, 'PAC', 'PM', value, role=role)
for x in ['HG', 'H1', 'H2', 'HC1', 'HC2']:
    person(x, extra='1 RESN confidential' if x == 'HG' else '')
fam('HF0', 'HG', None, ['H1', 'H2'])
fam('HF1', 'H1', None, ['HC1'])
fam('HF2', 'H2', None, ['HC2'])
pair('Private only common ancestor visitor', 'HC1', 'HC2', 0)
pair('Private only common ancestor manager', 'HC1', 'HC2', .0625, role='admin')

# Fourth-cousin partners: compare own nephews with the partner's nephews.
for x in ['RG1', 'RG2', 'RA1', 'RA2', 'RA3', 'RA4', 'RB1', 'RB2', 'RB3', 'RB4',
    'RAM', 'RBM', 'RPRO', 'ROWN', 'RWIFE', 'RWSIB', 'RNP', 'RN', 'RGNP', 'RGN',
    'RONP', 'RON', 'ROGNP', 'ROGN']:
    person(x)
people['RPRO']['name'] = 'Proband FourthCousin'
people['RWIFE']['name'] = 'Wife FourthCousin'
people['RN']['name'] = 'Partners nephew FourthCousin'
people['RGN']['name'] = 'Partners grandnephew FourthCousin'
people['RON']['name'] = 'Own nephew FourthCousin'
people['ROGN']['name'] = 'Own grandnephew FourthCousin'
fam('RF0', 'RG1', 'RG2', ['RA1', 'RB1'])
for branch in ['A', 'B']:
    for generation in range(1, 4):
        fam(f'RF{branch}{generation}', f'R{branch}{generation}', None, [f'R{branch}{generation+1}'])
fam('RFA4', 'RA4', 'RAM', ['RPRO', 'ROWN'])
fam('RFB4', 'RB4', 'RBM', ['RWIFE', 'RWSIB'])
fam('RFPAIR', 'RPRO', 'RWIFE', [])
fam('RFN', 'RWSIB', 'RNP', ['RN'])
fam('RFGN', 'RN', 'RGNP', ['RGN'])
fam('RFON', 'ROWN', 'RONP', ['RON'])
fam('RFOGN', 'RON', 'ROGNP', ['ROGN'])
for title, person_id, r in [('Fourth-cousin spouse', 'RWIFE', 1/512),
    ('Partners nephew: half spouse coefficient', 'RN', 1/1024),
    ('Partners grandnephew: quarter spouse coefficient', 'RGN', 1/2048),
    ('Own biological nephew', 'RON', .25), ('Own biological grandnephew', 'ROGN', .125)]:
    pair(title, 'RPRO', person_id, r)

lines = ['0 HEAD', '1 SOUR HH_EXTENDED_FAMILY_TESTS', '1 SUBM @TESTSUB@', '1 GEDC', '2 VERS 5.5.1',
         '2 FORM LINEAGE-LINKED', '1 CHAR UTF-8', '0 @TESTSUB@ SUBM', '1 NAME Synthetic module tests']
for xref, data in people.items():
    lines += [f'0 @{xref}@ INDI', '1 NAME ' + data['name'], '1 SEX U', '1 DEAT Y']
    if data['extra']:
        lines += data['extra'].splitlines()
    for family, extra in data['famc']:
        lines.append(f'1 FAMC @{family}@')
        if extra:
            lines += extra.splitlines()
    lines += [f'1 FAMS @{family}@' for family in data['fams']]
for xref, (father, mother, children, extra) in families.items():
    lines.append(f'0 @{xref}@ FAM')
    if father:
        lines.append(f'1 HUSB @{father}@')
    if mother:
        lines.append(f'1 WIFE @{mother}@')
    for child in children:
        lines.append(f'1 CHIL @{child}@')
        if child in extra:
            lines += extra[child].splitlines()
lines += ['0 TRLR', '']
(root / 'relationship-coefficients-synthetic.ged').write_text('\n'.join(lines), encoding='utf-8')
(root / 'relationship-coefficients-cases.json').write_text(
    json.dumps(cases, ensure_ascii=False, indent=2) + '\n', encoding='utf-8')
print(f'Created {len(people)} synthetic people, {len(families)} families and {len(cases)} reference cases.')
