# Custom Tokens

---

Custom Tokens gives the user the ability to create custom tokens for specific
replacements that can improve other modules relying on
<a href="http://drupal.org/project/token">Token</a>.

## Table of contents

- Requirements
- Installation
- Configuration

## Requirements

Drupal core modules

- Filter
- Text

Outside Drupal core modules

- Token

## Installation:

1. Use Composer or download Custom Tokens and Token modules.
2. Enable Custom Tokens and Token modules.
3. Assign permissions "administer custom tokens" and "administer custom token
   types" to any role you would like to be able to manage custom tokens
   or types.

## Configuration

- **To create tokens:**

  - Go to "Administer" -> "Structure" -> "Custom tokens".

- **To create token types:**

  - Go to "Administer" -> "Structure" -> "Custom tokens".
  - Click on Custom Token Types tab.

## Quick start

Example: a site-wide list of keywords that editors can change without code.

1. Go to **Structure** > **Custom tokens** and click **Add token**.
2. Fill in the form:
   - **Name**: a readable name, e.g. "Keywords".
   - **Machine name ID**: e.g. `keywords`.
   - **Description**: optional, shown in the token browser.
   - **Content**: the replacement value, e.g. `good,nice,friendly`. The content
     is output through the selected text format, so use a format that allows
     the markup you need.
3. Save the token. It is now available as `[custom:keywords]`.

Tokens have the format `[type:machine_name]`, where `type` is the machine name
of the custom token type. The module comes with the token type "Custom"
(`custom`). To group tokens under another prefix, add more token types under
**Structure** > **Custom tokens** > **Custom token types**. Their machine names
may only contain lowercase letters, numbers and hyphens, e.g. `site-texts`.
When there are several token types, **Add token** first asks for the type.


## Usage

- **In the UI:** Any module that offers the token browser lists custom tokens
  below their token type. In text fields, enable the "Replace tokens" filter of
  the [Token Filter](https://www.drupal.org/project/token_filter) module in the
  text format, then enter `[custom:keywords]` in the text.
- **In code:** Replace tokens with the Token service:

  ```php
  $keywords = \Drupal::token()->replace('[custom:keywords]');
  ```

  Pass the `langcode` option to get a translation of a token:

  ```php
  $keywords = \Drupal::token()->replace('[custom:keywords]', [], ['langcode' => 'de']);
  ```

Custom tokens are translatable. Custom tokens are content entities, so use
**Manage fields** of a token type to add fields.
