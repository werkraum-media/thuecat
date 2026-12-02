<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Domain\Repository\PageRepository;
use WerkraumMedia\ThueCat\Domain\Model\PlaceFacet;

$flexform = static function (string ...$settings): string {
    $fields = '';
    foreach ($settings as $name => $value) {
        $fields .= '
                <field index="settings.' . $name . '">
                    <value index="vDEF">' . $value . '</value>
                </field>';
    }

    return '<?xml version="1.0" encoding="utf-8" standalone="yes" ?>
<T3FlexForms>
    <data>
        <sheet index="sDEF">
            <language index="lDEF">' . $fields . '
            </language>
        </sheet>
    </data>
</T3FlexForms>';
};

$page = (static fn (int $uid, string $title, string $slug): array => [
    'uid' => (string)$uid,
    'pid' => '1',
    'title' => $title,
    'doktype' => PageRepository::DOKTYPE_DEFAULT,
    'slug' => $slug,
]);

$plugin = (static fn (int $uid, string $flexform): array => [
    'uid' => (string)$uid,
    'pid' => (string)$uid,
    'CType' => 'werkraummedia_thuecatplacelist',
    'header' => 'Place List',
    'colPos' => '0',
    'sys_language_uid' => '0',
    'pages' => '11',
    'recursive' => '0',
    'pi_flexform' => $flexform,
]);

$place = (static fn (int $uid, string $title, int $facets, array $venueFields = []): array => [
    'uid' => (string)$uid,
    'pid' => '11',
    'facets' => (string)$facets,
    'title' => $title,
    'description' => '',
    'town' => '',
    'url' => '',
    'sys_language_uid' => '0',
    ...$venueFields,
]);

return [
    'pages' => [
        [
            'uid' => '1',
            'pid' => '0',
            'title' => 'Root',
            'doktype' => PageRepository::DOKTYPE_DEFAULT,
            'slug' => '/',
        ],
        $page(10, 'Every Facet', '/every-facet/'),
        $page(20, 'Gastronomy And Lodging', '/gastronomy-and-lodging/'),
        [
            'uid' => '11',
            'pid' => '1',
            'title' => 'Storage',
            'doktype' => PageRepository::DOKTYPE_SYSFOLDER,
        ],
    ],
    'tt_content' => [
        $plugin(10, $flexform()),
        $plugin(20, $flexform(facets: (string)(PlaceFacet::Gastronomy->bit() | PlaceFacet::Lodging->bit()))),
    ],
    'tx_thuecat_place' => [
        $place(1, 'Stadtmuseum Erfurt', PlaceFacet::TouristAttraction->bit()),
        $place(2, 'Tagungshotel am Dom', PlaceFacet::Lodging->bit() | PlaceFacet::MeetingVenue->bit(), ['maximum_attendee_capacity' => '250']),
        $place(3, 'Ratskeller Erfurt', PlaceFacet::Gastronomy->bit()),
        $place(4, 'Hotel mit Restaurant', PlaceFacet::Gastronomy->bit() | PlaceFacet::Lodging->bit()),
        $place(5, 'Spielplatz am Petersberg', 0),
    ],
];
