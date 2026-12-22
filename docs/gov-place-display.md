# GOV place display

The place-source settings can show GOV administrative hierarchies at the event
date and/or today alongside GEDCOM PLAC and local shared places. GOV4Webtrees
must be enabled and a visible `_GOV` identifier must be recorded directly on the
event, under `PLAC`, or on its visible linked shared place. These options are off
by default and do not replace the independently configured local sources.

Historical results cover the event's bounded date interval and retain dated
variants. Missing or open event dates do not silently become today. Each GOV
result identifies its time reference and validity; unavailable results are marked.
The same configuration is used in person boxes, family-detail dialogs and print.

GOV rows load as visible events appear. The server rechecks record and fact
visibility before retrieving a hierarchy; responses are private and not cached by
the browser. Only the public GOV identifier is sent to GOV4Webtrees/GOV; personal
names, record identifiers and event dates are not sent to GOV. The server IP
address and ordinary network metadata are visible to the GOV service. GOV access
uses the enabled provider's public-object cache and is bounded by time and object
limits. JavaScript is needed to load GOV rows; local sources remain available.

The optional `privacyNotices()` contract reports GOV to `hh_legal_notice` only
when historical and/or current GOV hierarchies are selected and a compatible,
enabled GOV4Webtrees provider is available. The notice identifies the server-side
lookup and public GOV IDs, server IP address and request metadata, explicitly
distinguishing them from personal names, record IDs, event dates and the visitor's
browser IP. It uses the common name `GOV` and `service_id: gov`, like CFT and
External Places, so the privacy policy can consolidate the provider while
retaining each module's specific use. Generating the notice performs no GOV request. There is no
dependency on `hh_legal_notice`; without it, the module works as before.
The provider's privacy link is
[CompGen's privacy policy](https://www.compgen.de/datenschutzerklaerung/);
the GOV homepage remains the separate service URL.

The provider bridge is adapted from Contextual Family Tree and GOV4Webtrees API
revision `3d37f758a964e0fdd93104f05ee17cc0ea2e3db4` by Richard Cissée,
GPL-3.0-or-later. It is optional and does not require the Contextual Family Tree
module. Political hierarchy alternatives are retained; religious hierarchies are
not included.
