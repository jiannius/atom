<atom:docs.example
title="Basic"
description="Slot-based items. Multiple panels can be open at once. A closed item's panel is inert, so its fields can't take focus or be reached by native validation: open the item before focusing a field in it (a required field in a folded item can block a plain form submit; atom:form is novalidate by default). An accordion repeated across a layout and a view, or across an island, can get duplicate generated ids: give such items an explicit id."
view="atom::docs.demos.accordion.basic"/>

<atom:docs.example
title="Exclusive"
description="Add the exclusive prop so only one panel is open at a time."
view="atom::docs.demos.accordion.exclusive"/>

<atom:docs.example
title="Expanded by default"
description="Mark an item expanded to have it open on load."
view="atom::docs.demos.accordion.expanded"/>
