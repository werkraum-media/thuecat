.. include:: ../Includes.txt
.. _places:

======
Places
======

Sights, restaurants, hotels, shops, meeting venues, car parks, charging stations, playgrounds:
whatever ThueCat delivers as a place is stored in one table, :sql:`tx_thuecat_place`. What a place
is used as is told by its facets, what it is about by its categories.

.. contents:: On this page
   :local:
   :depth: 1

.. _places-facets:

Facets
======

A place carries every facet its upstream types signal, so a conference hotel with a restaurant has
three. The import writes the facets on every run; they are read-only in the backend.

.. list-table::
   :header-rows: 1

   * - Facet
     - Value
     - Set by ``@type``
   * - Tourist attraction
     - 1
     - ``ttgds:PointOfInterest``
   * - Gastronomy
     - 2
     - ``schema:FoodEstablishment``
   * - Lodging
     - 4
     - ``schema:LodgingBusiness``
   * - Shopping
     - 8
     - ``schema:Store``
   * - Meeting venue
     - 16
     - ``thuecat:MeetingCongress``, ``thuecat:MeetingCongressHotel``

A place without any of these types has no facet. It is imported and listed like any other place.

In the backend form a field that only makes sense for a facet, such as the seats of a restaurant, is
shown on places with that facet. The fields of charging stations and campground pitches are shown
where they are filled.

Lists select places by facet, see :ref:`frontend-output-plugin-settings-facets`.

.. _places-values:

Where a value is stored
=======================

.. list-table::
   :header-rows: 1

   * - Upstream value
     - Stored as
   * - Title, description, coordinates, URLs, yes/no answers, capacities, check-in times,
       distances
     - A field of the place. A yes/no field tells "no" from "not delivered"; distances are in metres.
   * - A value from a ThueCat vocabulary, such as a payment method or an amenity
     - A :ref:`vocabulary term <places-terms>` related to the place
   * - Any other text or number
     - A :ref:`fact <places-facts>` of the place
   * - Nested data: addresses, opening hours, offers and prices, parking, accommodation units,
       charging points, certifications, additional descriptions, distances to public transport
     - An inline record of the place
   * - Another ThueCat object: town, organisation, trail, place, meeting room
     - A relation
   * - Anything else
     - Not stored: a :ref:`known skip <places-known-skips>` or an
       :ref:`unmapped property <places-unmapped>`

A new vocabulary value, or a new property carrying text, numbers or vocabulary values, is therefore
imported without a change to the extension.

.. _places-terms:

Vocabulary terms
----------------

A term is a record of :sql:`tx_thuecat_vocabulary_term`, shared by all places of a storage folder
and created by the import. It names the property it was delivered under, so one value delivered
under two properties is two terms. Its title comes from the ThueCat ontology in the languages of the
site; without a label there, it is the value's own name.

Terms no place relates any more stay. A removal deletes them with the last place of their folder,
see :ref:`removal-module-what-goes`.

.. _places-facts:

Facts
-----

A fact is an inline record of the place. It holds the property, the value as delivered, and the unit
of a quantity: the minimum age, the start of construction, a slogan. Text in several languages is
stored once per language the place is translated into.

Persons and architects a place names are stored as facts holding their name.

.. _places-known-skips:

Known skips
===========

These properties of a place are not imported, and the import log does not mention them:

.. list-table::
   :header-rows: 1

   * - Property
     - Reason
   * - ``rdfs:label``
     - Mirrors schema:name
   * - ``dcterms:title``
     - Mirrors schema:name
   * - ``dcterms:description``
     - Mirrors schema:description
   * - ``dcterms:identifier``
     - Mirrors schema:identifier
   * - ``tourism:channel``
     - Publication channel of the ThueCat system
   * - ``schema:availableLanguage``
     - Languages of the ThueCat record, not of the place
   * - ``thuecat:accessibilitySpecification``
     - Accessibility specifications are not imported
   * - ``thuecat:winterActivityCondition``
     - Live condition
   * - ``thuecat:operatingCondition``
     - Live condition
   * - ``thuecat:webcam``
     - Live condition
   * - ``schema:subjectOf``
     - Reference not followed
   * - ``schema:availableService``
     - Reference not followed
   * - ``schema:audience``
     - Reference not followed
   * - ``schema:logo``
     - Reference not followed
   * - ``thuecat:containedInSkiResort``
     - Ski resorts are no relation target
   * - ``schema:aggregateRating``
     - Third-party review score, stale between imports
   * - ``schema:owns``
     - Reference not followed
   * - ``schema:parentOrganization``
     - Reference not followed
   * - ``schema:areaServed``
     - Reference not followed
   * - ``schema:author``
     - Publisher of the ThueCat record, not of the place
   * - ``schema:copyrightHolder``
     - Publisher of the ThueCat record, not of the place
   * - ``schema:sourceOrganization``
     - Publisher of the ThueCat record, not of the place

Regions and administrative associations are not imported either: a place relates to the town it lies
in, not to the region.

.. _places-unmapped:

Unmapped properties
===================

A property that is neither imported nor a known skip is reported in the import log as
:guilabel:`Unmapped Property`, a warning naming the property and whether its value is a reference or
nested data. It is reported once per imported root. Nothing of it is stored.

Such an entry means that ThueCat delivers data the extension does not know yet. The place itself is
imported.