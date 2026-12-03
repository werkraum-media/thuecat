.. include:: ../../Includes.txt

.. _frontend-output-places:

======
Places
======

Every place renders through the same templates, whatever it is. The templates decide by facet, see
:ref:`places-facets`, which sections a place gets.

.. contents:: On this page
   :local:

.. _frontend-output-places-facets:

Facet sections
==============

The model answers per facet: :fluid:`{place.touristAttraction}`, :fluid:`{place.gastronomy}`,
:fluid:`{place.lodging}`, :fluid:`{place.shopping}` and :fluid:`{place.meetingVenue}`.
:fluid:`{place.facetMembers}` lists the facets a place carries.

.. code-block:: html
   :caption: EXT:my_extension/Resources/Private/Partials/Place/Facets.fluid.html

   <f:if condition="{place.lodging}">
       <p>{place.checkinTime} – {place.checkoutTime}</p>
   </f:if>

The stub :file:`Place/Show` renders the sections through :file:`Partials/Place/Facets`, with one
section per facet that has fields of its own.

A yes/no field holds ``true``, ``false`` or an empty string for "not delivered". Compare it against
the empty string to decide whether to show it: Fluid reads the string ``false`` as false. The
partial :file:`Place/Field` does so with ``format: 'triState'``.

.. _frontend-output-places-terms:

Terms
=====

:fluid:`{place.termGroups}` holds the vocabulary terms keyed by the property they were delivered under, in upstream
order and in the language of the request:

.. code-block:: html

   <f:for each="{place.termGroups}" key="property" as="terms">
       <h3><f:translate key="content.termGroup.{property}" extensionName="thuecat" default="{property}" /></h3>
       <f:for each="{terms}" as="term">{term.title} </f:for>
   </f:for>

The set of properties is open, so a heading falls back to the property name, for example
``schema:paymentAccepted``. Values meaning "none" or "no information" are terms too; leave them out
in your template where they do not help the visitor.

.. _frontend-output-places-facts:

Facts
=====

:fluid:`{place.factsInline}` holds the facts. Each has a ``property``, a ``value`` as delivered, the same value as
``valueNumber`` where it is numeric, a ``unit`` and a ``datatype``. The stub is :file:`Partials/Place/Facts`.

.. _frontend-output-meeting-venues:
.. _frontend-output-meeting-venues-rooms:

Meeting rooms
=============

``getMeetingRooms()`` returns the rooms a meeting venue names, in upstream order.
``getMeetingRoomTable()`` returns every room once: each room of the venue, followed by the rooms
reached only through it, such as the parts of a divisible hall. Render the room table and the room
details from it; templates need no graph work.

Meeting rooms have no detail page. The stub room table links each room to its details further down
the page, at the anchor ``#meeting-room-<uid>``.

The detail page cache is tagged with the rooms it rendered, so an import changing a room refreshes
the venue page.