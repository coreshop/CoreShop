# Index for Layered Navigation

Creating an effective layered navigation (faceted navigation) in CoreShop requires setting up an index of your products.
This index plays a crucial role in enhancing search and filter capabilities within your product catalog.

## Create a New Index

CoreShop currently supports the following types of indexes:

- **MySQL**: Utilizes a MySQL database for indexing.
- **OpenSearch** (since 4.1.3): Utilizes an [OpenSearch](https://opensearch.org/) cluster for indexing.
- **Elasticsearch** (since 5.0): Utilizes an [Elasticsearch](https://www.elastic.co/elasticsearch) cluster for indexing, using the same worker as OpenSearch.

### OpenSearch / Elasticsearch

The OpenSearch worker supports both OpenSearch and Elasticsearch clusters. Depending on your engine, install one of
the Pimcore client packages:

```bash
# For OpenSearch
composer require pimcore/opensearch-client

# For Elasticsearch
composer require pimcore/elasticsearch-client
```

Configure one or more clients via the corresponding configuration tree. Note that the two bundles use different
keys: [pimcore/opensearch-client](https://github.com/pimcore/opensearch-client) uses `clients`, while
[pimcore/elasticsearch-client](https://github.com/pimcore/elasticsearch-client) uses `es_clients`:

```yaml
# OpenSearch
pimcore_open_search_client:
    clients:
        default:
            hosts: ['https://opensearch:9200']
            username: 'admin'
            password: 'somethingsecret'

# Elasticsearch
pimcore_elasticsearch_client:
    es_clients:
        default:
            hosts: ['https://elasticsearch:9200']
            username: 'elastic'
            password: 'somethingsecret'
```

Every configured client is automatically registered and can be selected when creating an index with the type
**OpenSearch**. If both packages are installed and a client name exists in both configurations, the OpenSearch client
keeps the plain name and the Elasticsearch client is available as `elasticsearch_<name>`.

The worker provides the following options:

| Option             | Description                                                    |
|--------------------|----------------------------------------------------------------|
| Client             | The search client to use (from the configuration above).       |
| Number of Shards   | Number of shards for the created index (default `1`).          |
| Number of Replicas | Number of replicas for the created index (default `1`).        |

#### How the worker stores and queries the products

The filters of a category behave the same with both workers: the same filter configuration lists the same products,
offers the same values with the same counts and sorts the same way (the storefront tests run the same examples on
both, see [Testing the storefront](../../15_Frontend_Bundle/03_Testing.md)). What to know about the OpenSearch
documents:

- Choose the column types of the worker: `keyword` for values that are filtered and offered as a whole (SKUs, the
  comma separated values of a multiselect), `text` for full text (searched word by word, not sortable and not offered
  as filter values), `integer`/`double`/`boolean` for numbers and flags.
- Localized columns and the system attribute `name` are objects with one property per language (`name.en`); conditions,
  filter values and the sort order use the language of the listing.
- The category ids (`categoryIds`, `parentCategoryIds`) and the stores are arrays of integers, the relations of a
  product nested documents (`_relations` with `src`, `dest`, `fieldname`, `type`).
- `LIKE` conditions (search, comma separated values) are case-insensitive wildcard queries, like MySQL's `LIKE`; on a
  `text` column every word of the search term has to match a word of the column.
- A listing counts all its products (the pagination uses it), not only those of the loaded page.

Since 2026.x the nested `_relations` documents are mapped explicitly (`fieldname` and `type` as `keyword`). An index
created before keeps answering relational filters only after it has been created again: save the index once in the
Studio (this re-creates the OpenSearch index) and re-index the products (`coreshop:index`).

### Adding Fields to the Index

To add new fields to the index:

1. Simply drag and drop the field from the left tree into the right tree.

![Index Fields](img/fields.png)

A field can be added more than once, for example to index it with different interpreters.
Columns are identified by their **Name**, which becomes the column name in the index table,
so the name has to be unique within an index (case-insensitive). When a field is added whose
name is already taken, a free name is proposed (`sku` → `sku_2`), which can be changed in the
field dialog. Saving an index with duplicate column names fails with a validation error.

### Field Properties

Each field in the index requires certain properties to be configured:

![Field](img/field.png)

| Field                              | Description                                                                                                                                                          |
|------------------------------------|----------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| Key                                | The Pimcore field name.                                                                                                                                              |
| Name                               | The name of the field in the index. Must be unique within the index.                                                                                                 |
| Getter Class                       | Important for field-types like "Localized Fields", "Classification Store", "Object Brick", and "Field Collection". Used to retrieve the correct value for the index. |
| [Interpreter](./01_Interpreter.md) | Transforms values before they are stored in the index, e.g., resolving dependencies or creating a similarity index.                                                  |
| Type                               | The field type in the index, depending on the index type                                                                                                             |
| Getter Config                      | Configuration options for the Getter, such as language for Localized Fields.                                                                                         |

## Re-Indexing Products

After modifying the index, it's necessary to re-index your products using a CLI command:

```bash
$ php bin/console coreshop:index
```

For selective re-indexing, specify IDs or names of the indices as arguments. For example, to re-index only indices with
IDs 1 and 2 and the index named "Products":

```bash
php bin/console coreshop:index 1 2 Products
```

## Messenger

Remember to process the queue coreshop_index to automatically index your products when they are saved. This ensures that
your product index remains up-to-date with all the latest changes.

```bash
bin/console messenger:consume coreshop_index
```