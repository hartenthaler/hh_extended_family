<?php

declare(strict_types=1);

// php tests/family-status-links.php /path/to/webtrees-with-vendor
require __DIR__ . '/privacy.php';

use Hartenthaler\Webtrees\Module\ExtendedFamily\Relationships\RelationshipStatus;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Nephews_and_nieces;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\PersonLabels;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Presentation\RecordLinks;
use Hartenthaler\Webtrees\Module\ExtendedFamily\Uncles_and_aunts_bm;

$partner = $person('ILINKPARTNER', '1 NAME Leopoldine /Fixture/');
$sister = $person('ILINKSISTER', "1 NAME Sister /Fixture/\n1 SEX F");
$publicFamily = new PrivacyFamily('F247', "0 @F247@ FAM\n1 HUSB @IPUBLIC@\n1 WIFE @ILINKPARTNER@", null, $tree);
$maskedFamily = new PrivacyFamily('FMASKLINK', "0 @FMASKLINK@ FAM\n1 HUSB @IPUBLIC@\n1 WIFE @INAME@", null, $tree);
$privateFamily = new PrivacyFamily('FPRIVATE_LINK', "0 @FPRIVATE_LINK@ FAM\n1 HUSB @IPUBLIC@\n1 WIFE @ILINKPARTNER@", null, $tree);
$privateFamily->visible = false;
$states = [];
foreach (['', 'divorced', 'annulled', 'death', 'remarried', 'unclear', 'separated', 'divorce-filed'] as $outcome) {
    $states[] = new RelationshipStatus('marriage', $outcome);
}
foreach (['unknown', 'parents', 'unclear', 'engagement', 'partnership'] as $kind) {
    $states[] = new RelationshipStatus($kind);
}
$states[] = new RelationshipStatus('partnership', 'ended');
foreach (['birth', 'adopted', 'foster', 'rada', 'none', 'unspecified'] as $parentage) {
    $states[] = new RelationshipStatus('parents', '', [$parentage]);
}
$views = [
    ['reference-person', 'Partners of siblings', $public],
    ['reference-person', 'Partners of siblings', $sister],
    ['reference-person', 'Partners of siblings', $partner],
    ['reference-person', 'Partners of siblings', $hidden],
    ['partners', '', $public],
    ['family-reference', '', $public],
    ['child-family', '', $public],
    ['children-in-law', 'Partners of biological children', $public],
    ['reference-person', 'Siblings of partners', $public],
    ['reference-person', 'Siblings of partners', $hidden],
    ['reference-person', 'Partners of siblings-in-law', $public],
    ['reference-person', 'Partners of siblings-in-law', $hidden],
    ['co-siblings-in-law', 'Siblings of siblings-in-law', $public],
    ['co-siblings-in-law', 'Siblings of siblings-in-law', $hidden],
    ['co-siblings-in-law', 'Partners of siblings-in-law', $public],
    ['co-siblings-in-law', 'Partners of siblings-in-law', $hidden],
    ['nephews-and-nieces', Nephews_and_nieces::GROUP_NEPHEW_NIECES_CHILD_SIBLING, $public],
    ['nephews-and-nieces', Nephews_and_nieces::GROUP_NEPHEW_NIECES_CHILD_SIBLING_PARTNER, $public],
];
foreach ([Uncles_and_aunts_bm::GROUP_UNCLEAUNTBM_BIO_PARENT, Uncles_and_aunts_bm::GROUP_UNCLEAUNTBM_SOCIAL_PARENT, Uncles_and_aunts_bm::GROUP_UNCLEAUNTBM_STEP_PARENT] as $groupName) {
    $views[] = ['reference-person', $groupName, $public];
    $views[] = ['reference-person', $groupName, $hidden];
}
$linkChecks = 0;
foreach ([$publicFamily, $maskedFamily, $privateFamily] as $familyConnection) {
    foreach ($states as $state) {
        foreach ($views as [$view, $groupName, $reference]) {
            $entry = (object) ['family' => $familyConnection, 'familyStatus' => $state, 'referencePersons' => [1 => $reference, 2 => $partner]];
            $variables = ['entry' => $entry, 'group' => (object) ['groupName' => $groupName, 'partner' => $public], 'extfam_obj' => (object) ['proband' => (object) ['indi' => $public]], 'coreLabels' => PersonLabels::coreRelationshipLabels(), 'prev_id' => '', 'prev_id1' => '', 'prev_id2' => '', 'i' => 1, 'indi' => $public, 'individual' => $partner, 'propName' => 'parents'];
            $html = $render('partials/family-part-renderers/grouped-headings/' . $view . '.phtml', $variables);
            $expected = RecordLinks::recordLink($familyConnection);
            $check(str_contains($html, $expected), 'Family reference missing: ' . $view . '/' . $groupName . '/' . $state->kind . '/' . $state->outcome);
            $check(str_contains($html, ':&nbsp;' . $expected) || str_contains($html, ': ' . $expected), 'Colon missing before family reference: ' . $view . '/' . $groupName);
            if ($groupName === 'Partners of siblings' || str_starts_with($groupName, 'Partners of siblings and half siblings of')) {
                $check(str_contains($html, $state->label()), 'Partner heading must include the status of the entry family');
            }
            if ($familyConnection === $privateFamily) {
                $check(!str_contains($html, '/record/FPRIVATE_LINK') && !str_contains($html, '/family/FPRIVATE_LINK'), 'Private family remains unlinked in ' . $view);
            }
            ++$linkChecks;
        }
        // Parents-in-law use their own renderer, for both proband connections
        // and the parents' family. No person boxes are needed for this test.
        $group = (object) ['partner' => $public, 'entries' => [], 'partnerFamilies' => [$familyConnection], 'family' => $familyConnection, 'familyStatus' => $state];
        $html = $render('partials/family-part-renderers/parents-in-law.phtml', ['filterObj' => (object) ['efp' => (object) ['parents_in_law' => (object) ['groups' => [$group]]]], 'propName' => 'parents_in_law', 'extfam_obj' => (object) ['config' => (object) ['showRelationshipToProband' => false]]]);
        $check(str_contains($html, 'Parents of <span class="hh_extended_family_name">'), 'Parents-in-law heading identifies whose parents are shown');
        $check(substr_count($html, RecordLinks::recordLink($familyConnection)) === 2, 'Parents-in-law connection and parent family retain their references');
        $check(substr_count($html, ':&nbsp;' . RecordLinks::recordLink($familyConnection)) === 2, 'Parents-in-law descriptions separate status and family with a colon');
        ++$linkChecks;
    }
}
echo "$linkChecks family-heading variants passed, covering all new status labels and privacy branches\n";
