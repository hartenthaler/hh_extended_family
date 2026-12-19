<?php

declare(strict_types=1);

// php tests/rada-labels.php /path/to/webtrees-with-vendor
require __DIR__ . '/calculations.php';

use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamily;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\RadaLabels;

$tree->role = 'none';
$nurse = $person('C1', "1 NAME Nurse /Milk/\n1 SEX F\n1 FAMS @FC@");
$father = $person('C2', "1 NAME Father /Milk/\n1 SEX M\n1 FAMS @FC@");
$brother = $person('C3', "1 NAME Brother /Milk/\n1 SEX M\n1 FAMC @FC@\n2 PEDI birth");
$milkDaughter = $person('C4', "1 NAME Daughter /Milk/\n1 SEX F\n1 FAMC @FREALC@\n2 PEDI birth"
    . "\n1 FAMC @FC@\n2 PEDI rada");
$adopted = $person('C5', "1 NAME Adopted /Child/\n1 SEX F\n1 FAMC @FC@\n2 PEDI adopted");
$milkSister = $person('C6', "1 NAME Sister /Milk/\n1 SEX F\n1 FAMC @FC@\n2 PEDI rada");
$milkSibling = $person('C7', "1 NAME Sibling /Milk/\n1 FAMC @FC@\n2 PEDI rada");
$realMother = $person('CR1', "1 NAME Biological /Mother/\n1 SEX F\n1 FAMS @FREALC@");
$realFather = $person('CR2', "1 NAME Biological /Father/\n1 SEX M\n1 FAMS @FREALC@");
$records['FC'] = new PrivacyFamily('FC', "0 @FC@ FAM\n1 HUSB @C2@\n1 WIFE @C1@"
    . "\n1 CHIL @C3@\n1 CHIL @C4@\n1 CHIL @C5@\n1 CHIL @C6@\n1 CHIL @C7@", null, $tree);
$records['FREALC'] = new PrivacyFamily('FREALC',
    "0 @FREALC@ FAM\n1 HUSB @CR2@\n1 WIFE @CR1@\n1 CHIL @C4@", null, $tree);
$config = $makeCalculationConfig(['parents', 'siblings']);
$family = new ExtendedFamily($milkDaughter, $config);
$all = $family->filters['all'];
$entriesById = static function (array $entries): array {
    $result = [];
    foreach ($entries as $entry) {
        $result[$entry->individual->xref()] = $entry;
    }
    return $result;
};
$socialParents = $entriesById($all->efp->parents->groups['Social parents']->entries);
$bioParents = $entriesById($all->efp->parents->groups['Biological parents']->entries);
$check(in_array('Wet nurse', $socialParents['C1']->labels, true)
    && in_array('Rada', $socialParents['C1']->labels, true), 'Rada mother carries wet-nurse and core Rada labels');
$check(!in_array('Wet nurse', $socialParents['C2']->labels, true)
    && in_array('Rada', $socialParents['C2']->labels, true), 'Rada father is not labelled as the wet nurse');
$check(!in_array('Wet nurse', $bioParents['CR1']->labels, true), 'Biological mother does not receive a Rada label');
$socialSiblings = $entriesById($all->efp->siblings->groups['Social siblings']->entries);
foreach (['C3' => 'Milk brother', 'C6' => 'Milk sister', 'C7' => 'Milk sibling'] as $id => $label) {
    $check(in_array($label, $socialSiblings[$id]->labels, true), 'Correct milk-sibling label for ' . $id);
}
$check(!in_array('Milk sister', $socialSiblings['C5']->labels, true),
    'An adopted child in the same family is not automatically a milk sibling');
$reverse = new ExtendedFamily($brother, $config);
$reverseSiblings = $entriesById($reverse->filters['all']->efp->siblings->groups['Social siblings']->entries);
$check(in_array('Milk sister', $reverseSiblings['C4']->labels, true), 'Birth sibling also sees the Rada child as milk sister');
$reverseParents = $entriesById($reverse->filters['all']->efp->parents->groups['Biological parents']->entries);
$check(!in_array('Wet nurse', $reverseParents['C1']->labels, true), 'Mother is not globally labelled as a wet nurse');
$privateRada = $person('C4H', "1 NAME Private /Milk/\n1 FAMC @FC@\n2 PEDI rada\n2 RESN confidential");
$check(RadaLabels::parentLabels($privateRada, $nurse, $records['FC']) === []
    && RadaLabels::siblingLabels($privateRada, $brother, $records['FC']) === [], 'Protected Rada link supplies no labels');
$adoptiveChild = $person('CA', "1 NAME Adopted /Proband/\n1 FAMC @FC@\n2 PEDI adopted");
$check(RadaLabels::parentLabels($adoptiveChild, $nurse, $records['FC']) === []
    && RadaLabels::siblingLabels($adoptiveChild, $brother, $records['FC']) === [],
    'Ordinary adoption does not acquire wet-nurse or milk-sibling labels');
$adoptedByMother = $person('CADOP', "1 NAME Adopted /ByMother/\n1 FAMC @FC@"
    . "\n1 ADOP\n2 FAMC @FC@\n3 ADOP WIFE");
$check(!in_array('Milk sibling', RadaLabels::siblingLabels($milkDaughter, $adoptedByMother, $records['FC']), true),
    'A visible adoption by the mother is not mistaken for shared wet nursing');
$nurse->visible = false;
$check(!in_array('Milk brother', RadaLabels::siblingLabels($milkDaughter, $brother, $records['FC']), true),
    'A protected mother does not supply a precise milk-sibling label');
$nurse->visible = true;
echo "Targeted Rada parent/sibling label checks passed\n";
