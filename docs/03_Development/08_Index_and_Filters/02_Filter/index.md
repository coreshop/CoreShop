# Filter Configuration

After setting up the product index, the next step is to configure filters. These filters enhance the user experience by
enabling customers to easily find products based on various criteria.

## Creating a New Filter

Filters can be tailored for different categories in your store. Each filter comprises settings, pre-conditions, specific
filters, and options for similar products. Custom filters can also be created as detailed
in [Custom Filters](01_Custom_Filter.md).

### Filter Settings

Configure the basic settings of your filter:

![Filter Settings](./img/filter-settings.png)

| Field            | Description                                                                                        |
|------------------|----------------------------------------------------------------------------------------------------|
| Name             | The name of the filter set.                                                                        |
| Index            | The index to be used for filtering.                                                                |
| Order            | The default order in which products are displayed (`asc`, `desc`).                                 |
| Order Key        | The index field used for sorting products (default for new filters: `name`).                       |
| Results per Page | Number of products displayed per page. This can be set using shop settings or overridden manually. |

### Pre-Conditions

Define pre-filters for the index:

![Filter Pre-Conditions](./img/filter-preconditions.png)

These pre-filters refine the initial dataset before any user-driven filtering. A pre-condition always uses the values of
its configuration (`preSelect`, `preSelects`, `preSelectMin`/`preSelectMax`, `searchTerm`, the inner conditions of a
nested condition); the parameters of the request do not change it, so visitors cannot lift it through the address of
the category page.

### Conditions

Set up various filters that will be available to customers:

![Filter Conditions](./img/filter-conditions.png)

CoreShop supports four main types of filters:

#### Select Condition

- **Description**: A dropdown field allowing the selection of a single option.
- **Example**:

  ![Filter Condition Select](./img/filter-condition-select.png)

#### Multiselect Condition

- **Description**: A list where multiple options can be selected.
- **Example**:

  ![Filter Condition Multiselect](./img/filter-condition-multiselect.png)

#### Range Condition

- **Description**: A slider representing a range, with automatic calculation of MIN and MAX values.
- **Example**:

  ![Filter Condition Range](./img/filter-condition-range.png)

#### Boolean Condition

- **Description**: A set of checkboxes for selecting various boolean (true/false) options.
- **Example**:

  ![Filter Condition Boolean](./img/filter-condition-boolean.png)

### All condition types in the storefront

Every condition type can be used as a condition (shown to the customer) and as a pre-condition. The storefront
(FrontendBundle) renders a condition with `Category/filter/_<template>.html.twig`; the inputs are named after the field,
so the chosen values are part of the address of the category page (`?sku[]=SKU-1&sku[]=SKU-3`).

| Type                           | Template                 | Request parameter                                   |
|--------------------------------|--------------------------|-----------------------------------------------------|
| `select`                       | `_select`                | `<field>=<value>` (radios)                          |
| `multiselect`                  | `_multiselect`           | `<field>[]=<value>` (checkboxes)                    |
| `select_from_multiselect`      | `_select`                | `<field>=<value>`, for comma separated values       |
| `multiselect_from_multiselect` | `_multiselect`           | `<field>[]=<value>`, for comma separated values     |
| `boolean`                      | `_boolean`               | `<field>=1` (products without a value are not offered) |
| `range`                        | `_range`                 | `<field>-min=<from>&<field>-max=<to>` (two number inputs, prefilled with the smallest and largest value) |
| `category_select`              | `_category_select`       | `categoryIds=<id>` (`parentCategoryIds` with subcategories) |
| `category_multiselect`         | `_category_multiselect`  | `categoryIds[]=<id>`                                |
| `relational_select`            | `_relational_select`     | `<field>=<object id>` (label: the object's name and the number of products) |
| `relational_multiselect`       | `_relational_multiselect`| `<field>[]=<object id>` (label: the object's name)  |
| `search`                       | `_search`                | `<name>=<text>`                                     |
| `nested`                       | `_nested`                | the parameters of its inner conditions              |

The values a condition offers are those of the products of the category with all other conditions applied (the
condition's own selection is left out). Filtering keeps the view, the sort order and the page size of the listing and
starts again on the first page.

### Sorting

The category page sorts by the `sort` parameter (`<name>_<direction>`, e.g. `name_desc`), or by the order key and
order of the filter. The direction follows the last underscore, so order keys with underscores work (`o_id_desc` sorts
by `o_id`). The sort select offers the names of `core_shop_frontend.category.valid_sort_options` and the order key of
the filter, and shows the sorting actually applied (an unknown `sort` falls back to `name_asc`). Labels:
`coreshop.ui.sort.<name>_<direction>` (`name_asc`, `o_id_desc`, ...).

Filters had the order key `o_id` by default, which the storefront ignored before 2026.x (it split `o_id_asc` at every
underscore and fell back to the name). New filters default to `name`, and the migration
`CoreShop\Bundle\IndexBundle\Migrations\Version20261129100000` changes existing filters with `o_id` to `name`, so
their order stays as it was. To sort a category by id on purpose, set the order key `o_id` again after the migration.

With these filter configurations, customers can easily navigate and discover products in your store, enhancing their
shopping experience.
