"""Optional large performance GEDCOM generator. Not part of ordinary tests."""
from pathlib import Path
import argparse

parser = argparse.ArgumentParser(description=__doc__)
parser.add_argument('--people', type=int, default=100000)
parser.add_argument('--generations', type=int, default=30)
parser.add_argument('--output', type=Path, required=True)
args = parser.parse_args()
if args.generations < 2 or args.people < args.generations * 4:
    parser.error('Use at least two generations and four people per generation.')
if args.output.exists():
    parser.error('The output file already exists.')
people, families, parent_families = [], {}, {}
previous = [[], []]
for generation in range(args.generations):
    count = args.people // args.generations + (generation < args.people % args.generations)
    current = [[], []]
    for offset in range(count):
        xref = 'P' + str(len(people) + 1)
        sex = offset % 2
        current[sex].append(xref)
        family = None
        if generation:
            # Repeated use of a bounded previous generation creates collapse after several generations.
            father = previous[0][(offset * 17 // 2) % len(previous[0])]
            mother = previous[1][(offset * 31 // 4) % len(previous[1])]
            key = (father, mother)
            if key not in families:
                families[key] = ('F' + str(len(families) + 1), [])
                parent_families.setdefault(father, []).append(families[key][0])
                parent_families.setdefault(mother, []).append(families[key][0])
            family, children = families[key]
            children.append(xref)
        people.append((xref, sex, generation, family))
    previous = current
args.output.parent.mkdir(parents=True, exist_ok=True)
with args.output.open('x', encoding='utf-8', newline='\n') as stream:
    stream.write('0 HEAD\n1 SOUR HH_EXTENDED_FAMILY_PERFORMANCE\n1 SUBM @SUB@\n1 GEDC\n2 VERS 5.5.1\n'
                 '2 FORM LINEAGE-LINKED\n1 CHAR UTF-8\n0 @SUB@ SUBM\n1 NAME Synthetic performance fixture\n')
    for xref, sex, generation, family in people:
        stream.write(f'0 @{xref}@ INDI\n1 NAME Synthetic {xref}\n1 SEX {"M" if sex == 0 else "F"}\n'
                     f'1 BIRT\n2 DATE {1300 + generation * 20}\n1 DEAT Y\n')
        if family:
            stream.write(f'1 FAMC @{family}@\n')
        for own in parent_families.get(xref, []):
            stream.write(f'1 FAMS @{own}@\n')
    for (father, mother), (family, children) in families.items():
        stream.write(f'0 @{family}@ FAM\n1 HUSB @{father}@\n1 WIFE @{mother}@\n')
        for child in children:
            stream.write(f'1 CHIL @{child}@\n')
    stream.write('0 TRLR\n')
print(f'Created {len(people)} people in {args.generations} generations: {args.output}')
