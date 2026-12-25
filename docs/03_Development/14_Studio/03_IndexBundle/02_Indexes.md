# Indexes in Studio v2

The index editor lets you configure which class fields are written to an index and how.

## Components Structure

```
IndexBundle/Resources/assets/pimcore-studio/src/modules/indexes/
├── IndexManager.tsx          # Main manager using EntityTabbedManager, builds the save payload
├── IndexDetail.tsx           # Tab container (Settings, Columns)
├── api.ts                    # IndexApi extending EntityApi
├── columnNames.ts            # Column name helpers (uniqueness, free name proposal)
└── components/
    ├── ColumnsPanel.tsx      # Split layout: class definition tree | selected fields
    ├── ClassDefinitionTree.tsx
    ├── SelectedFieldsTree.tsx
    └── FieldEditModal.tsx    # Edit a column (name, type, getter, interpreter)
```

## Column Identity

A column is identified by its **name**, not by its class field (`objectKey`):

- The same field may be indexed several times, e.g. with different interpreters.
- Fields of different object bricks, field collections or classification store groups share
  the same `objectKey` and `objectType`; only their getter configuration tells them apart.

The name is the column name of the index table, so it has to be unique within an index
(case-insensitive, like MySQL column names):

- `ColumnsPanel` proposes a free name when a field is added (`getUniqueColumnName`:
  `sku` → `sku_2`).
- `FieldEditModal` rejects a name that another column already uses (`isColumnNameTaken`).
- The backend validates the same with the `UniqueIndexColumnNames` constraint on
  `Index::$columns`.

A column also cannot take a name the worker keeps data of its own in. The MySQL worker uses `o_id`,
`o_key`, `o_virtualObjectId`, `o_virtualObjectActive`, `o_classId`, `o_className`, `o_type` and
`active` in its main table and `oo_id`, `language` and `name` (the name of the object) in its
localized table; the OpenSearch worker uses all of them (and `_relations`) in one document. The
columns of the index extensions (`IndexColumnsExtensionInterface::getSystemColumns()` /
`getLocalizedSystemColumns()`) are reserved as well. A worker tells its reserved names through
`WorkerReservedColumnNamesInterface::getReservedColumnNames($index, $column)` (for the table the
column ends up in); the `WorkerReservedIndexColumnNames` constraint on `Index::$columns` reports
such a column at its name ("name: This column name is reserved by the worker.") instead of letting
the save fail on the index structures. Rename the column (e.g. `name` of a localized field to
`productName`). A custom worker that does not implement the interface is not checked.

## Object Type, Getter and Column Type

- The **object type** of a column (`object`, `system`, `localizedfields`, `objectbricks`,
  `fieldcollections`, `classificationstore`) is the node type of the section of the class tree
  the field was taken from (`ClassDefinitionTree` passes it down to the fields). The backend
  validates the column `configuration` against the form of that object type (`className`/`key`
  of a brick, `className` of a field collection, `keyConfigId`/`groupConfigId` of a
  classification store group), and the MySQL worker puts `localizedfields` columns into the
  localized table.
- The tree proposes a getter (`brick`, `fieldcollection`, `classificationstore`) but no getter
  configuration: the getter forms have fields of their own (`brickField`, `collectionField`,
  `classificationStoreField`) that the user fills in the dialog.
- The **column types** the dialog offers are the mapping types of the worker of the index
  (`config.fieldTypes[worker]`, from `coreshop_index.worker_mapping_types`): `INTEGER`, `STRING`,
  … for MySQL, `keyword`, `text`, … for OpenSearch.

## Names of the Types

The selects of the workers, getters and interpreters show the names of the types, the stored value
stays the identifier. The name is the translation of a key in the `studio` domain:

| Type        | Translation key                           | Example                                                   |
|-------------|-------------------------------------------|-----------------------------------------------------------|
| Interpreter | `coreshop_index_interpreter_type_<type>`  | `coreshop_index_interpreter_type_objectProperty`: Object Property |
| Getter      | `coreshop_index_getter_type_<type>`       | `coreshop_index_getter_type_brick`: Object Brick          |
| Worker      | `coreshop_index_worker_type_<type>`       | `coreshop_index_worker_type_mysql`: MySQL                 |

A type without a translation shows its identifier. To name a custom interpreter (getter, worker),
add the key to the `studio.<locale>.yaml` translations of your bundle:

```yaml
# translations/studio.en.yaml
coreshop_index_interpreter_type_my_interpreter: 'My Interpreter'
```

`useIndexTypeName()` (`modules/shared/type-label.ts`) returns the name of a type; the column dialog,
the nested interpreters (`InterpreterWidget`, `InterpreterCollectionWidget`) and the schema form
fields of the types (`TypeChoiceSelect`, registered for the block prefixes
`coreshop_index_worker_choice`, `coreshop_index_interpreter_choice` and
`coreshop_index_getter_choice`) use it. The search of the selects matches names and identifiers.
The Behat suite `domain_studio_translation` checks that every type CoreShop registers has an
English and a German name.

## Worker Configuration

`SettingsForm` renders the form of the worker below the settings (`workers[].blockPrefix`). The
configuration belongs to the worker: switching the worker starts with an empty configuration,
and an index without configuration (the server returns an empty array) gets an empty object, a
form whose data is an array would lose the rows of its collections.

## Save Payload

`IndexManager` sends `columns` as a plain list. Do not key it by `objectKey` (or any other
field): columns with the same key would overwrite each other in the payload, and the
backend would delete the missing ones (`allow_delete` + orphan removal). The worker
configuration is sent as the worker form has it (`indexes`/`localizedIndexes` for MySQL,
`client`/`numberOfShards`/`numberOfReplicas` for OpenSearch).
