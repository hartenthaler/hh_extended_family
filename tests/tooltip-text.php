<?php

declare(strict_types=1);

// php tests/tooltip-text.php /path/to/webtrees-with-vendor
namespace Vesta {
    // Controlled HTML at the real module integration boundary; no Vesta installation required.
    final class VestaUtils
    {
        public static function get(string $class): object
        {
            return new class {
                public function getCloseRelationshipName(
                    \Fisharebest\Webtrees\Individual $proband,
                    \Fisharebest\Webtrees\Individual $individual
                ): string {
                    return $GLOBALS['tooltipRelationships'][$individual->xref()] ?? '';
                }
            };
        }
    }
}

namespace {
    require __DIR__ . '/privacy.php';

    use Hartenthaler\Webtrees\Module\ExtendedFamily\Calculation\DegreeLabels;
    use Hartenthaler\Webtrees\Module\ExtendedFamily\ExtendedFamilySupport;
    use Hartenthaler\Webtrees\Module\ExtendedFamily\Support\PlainText;

    foreach (['ex-echt&shy;genoot', 'ex-echt&#173;genoot', "ex-echt\u{00AD}genoot"] as $input) {
        $check(PlainText::fromHtml($input) === 'ex-echtgenoot', 'Soft hyphens become ordinary plain text');
    }
    $check(PlainText::fromHtml('<b>stiefbroer/&shy;stiefzus</b>') === 'stiefbroer/stiefzus',
        'Formatted relationship label loses markup and discretionary breaks');
    $check(PlainText::fromHtml('A &amp; B &quot;C&quot; &lt;literal&gt;') === 'A & B "C" <literal>',
        'Entities decode once without losing encoded literal text');

    $readTitle = static function (string $html, string $tag): string {
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
        return $dom->getElementsByTagName($tag)->item(0)->getAttribute('title');
    };
    foreach (['ex-echt&shy;genoot' => 'ex-echtgenoot', 'stiefbroer/&shy;stiefzus' => 'stiefbroer/stiefzus']
        as $html => $expected) {
        $xref = 'IT355' . count($records);
        $target = $person($xref, '1 NAME Tooltip /Person/');
        $GLOBALS['tooltipRelationships'][$xref] = '<span>' . $html . '</span>';
        $relationship = ExtendedFamilySupport::relationshipNameToProband($target, $public);
        $check($relationship === $expected, 'Vesta result is normalized at the source boundary');
        $check($readTitle(ExtendedFamilySupport::individualLink($target, $relationship), 'a') === $expected,
            'Rendered person-link tooltip contains readable relationship text');
    }

    $target = $person('IT355PATH', "1 NAME Jo\u{00AD}han /A&B/");
    $GLOBALS['tooltipRelationships'][$target->xref()] = 'stiefbroer/&shy;stiefzus';
    $path = (new DegreeLabels())->degreePathLabel([$public->xref(), $target->xref()], [],
        [$public->xref() => $public, $target->xref() => $target]);
    $expected = 'Visible Person → stiefbroer/stiefzus Johan A&B';
    $check($path === $expected, 'Degree paths contain decoded names and relationships');
    $box = $render('partials/degree-label.phtml', [
        'extfam_obj' => (object) ['config' => (object) ['showDegreeLabels' => true]],
        'entry' => (object) ['degrees' => [1], 'degreePaths' => [$path]],
    ]);
    $check($readTitle($box, 'span') === 'Degree paths: ' . $expected,
        'Production Degree tooltip is readable after attribute parsing');

    $unsafe = '<img src=x onerror=alert(1)> " onmouseover="alert(2)';
    $link = ExtendedFamilySupport::individualLink($target, $unsafe);
    $check($readTitle($link, 'a') === $unsafe, 'Final attribute escaping preserves literal punctuation');
    $dom = new \DOMDocument();
    $dom->loadHTML($link, LIBXML_NOERROR | LIBXML_NOWARNING);
    $check($dom->getElementsByTagName('img')->length === 0
        && !$dom->getElementsByTagName('a')->item(0)->hasAttribute('onmouseover'),
        'Decoded text cannot create markup or additional attributes');

    echo "$checks privacy and tooltip-text checks passed\n";
}
