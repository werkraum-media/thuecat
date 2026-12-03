.. include:: ../../Includes.txt
.. _content-element-example:

=======================
Content element example
=======================

A complete, ready-to-use content element built with :ref:`content_blocks:start`. This example is the
*selected list*: an editor picks a fixed set of places, rendered in the chosen order. Replace
``myvendor`` with your own vendor name.


.. code-block:: yaml
   :caption: EXT:myextension/ContentBlocks/ContentElements/place-list-selected/config.yaml

   name: myvendor/place-list-selected
   group: Thuecat Place
   prefixFields: true
   prefixType: vendor
   fields:
     - identifier: TYPO3/Header
       type: Basic
     - identifier: 'pi_flexform'
       type: 'FlexForm'
       useExistingField: true
       fields:
         - identifier: 'settings.selectedRecords'
           type: 'Select'
           renderType: 'selectMultipleSideBySide'
           foreign_table: 'tx_thuecat_place'
           foreign_table_where: 'AND {#tx_thuecat_place}.{#sys_language_uid} IN (0, -1)'

.. include:: _Snippets/PluginWiring.rst.txt

The :typoscript:`settings.selectedRecords` FlexForm field lets the editor choose the places;
the ``PlaceListSelected`` plugin renders them via the ``SelectedList`` template in the
picked order.

A selected list of trails is the same content element with :sql:`tx_thuecat_trail` as
``foreign_table`` and ``TrailListSelected`` as plugin name.

The other content elements follow the same shape, wired to their plugin name, with these fields:

.. list-table::
   :header-rows: 1

   * - Content element
     - Plugin name
     - Fields
     - Flexform Fields
   * - List
     - ``PlaceList``
     - :sql:`pages`, ``recursive``
     - :typoscript:`settings.itemsPerPage`, :typoscript:`settings.page.pid.thuecat_place_show`,
       :typoscript:`settings.sortBy`
   * - Filtered list
     - ``PlaceList``
     - same as the list
     - same as the list, plus :typoscript:`settings.facets`, :typoscript:`settings.towns`,
       :typoscript:`settings.categories`, :typoscript:`settings.keywords`
   * - Search and filter
     - ``PlaceSearch``
     - none
     - none
   * - Place detail
     - ``PlaceShow``
     - none
     - :typoscript:`settings.selectedRecord` (makes the plugin show the selected record, don't use
       as a link target for list pages)
   * - Trail detail
     - ``TrailShow``
     - none
     - :typoscript:`settings.selectedRecord` (makes the plugin show the selected record, don't use
       as a link target for list pages)

What each field does, and how to start the category and keyword trees at the right parent category,
is described in :ref:`frontend-output-plugin-settings`.