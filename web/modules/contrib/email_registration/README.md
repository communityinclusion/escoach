# Email Registration

Email Registration allows users to register and login with their email address
instead of using a separate username in addition to the email address. It will
automatically generate a username based on the email address but that behavior
can be overridden with a custom hook implementation in a site specific module.

If you use Drupal Commerce, adjust your checkout flow to use the alternative
login pane provided by this module.

For a full description of the module, visit the
[project page](https://www.drupal.org/project/email_registration).

Submit bug reports and feature suggestions, or track changes in the
[issue queue](https://www.drupal.org/project/issues/email_registration).

## Requirements

This module requires no modules outside of Drupal core.


## Installation

Install as you would normally install a contributed Drupal module. For further
information, see
[Installing Drupal Modules](https://www.drupal.org/docs/extending-drupal/installing-drupal-modules).


## Configuration

- You will probably want to change the welcome email `Administration
  -> Configuration -> People -> Account Settings` and replace instances of the
  token `[user:display-name]` with `[user:mail]`.

- The automatically generated username is still displayed name for posts,
  comments, etc. You can allow your users to change their username by granting
  the permission `Administration -> People -> Permissions` to "change own
  username". This privilege allows a user to change their username in "My
  Account".

- If you use Drupal Commerce, adjust your checkout flow to use the alternative
  login pane provided by this module.

- You can use the provided "Update username (from email_registration)" action
  to batch update multiple usernames to use the module's username definition
  used on new user registration.

## Behat

Set `login_field` to `mail` so the login steps submit the user's email
address. Set `text.username_field` to a locator for the login form's name
field. The default, `Username`, doesn't match: this module labels the field
`Email address`, or `Email address or username` when log in with username is
allowed. The field's ID, `edit-name`, works with both labels.

The examples below show `behat.yml` and `behat.php`. In `behat.php`,
`$profile` is your Behat profile.

### Behat Steps 4.x

```php
use Behat\Config\Extension;
use DrevOps\BehatSteps\Extension\ServiceContainer\BehatStepsExtension;

$profile->withExtension(new Extension(BehatStepsExtension::class, [
  'login_field' => 'mail',
  'text' => ['username_field' => 'edit-name'],
]));
```

```yaml
default:
  extensions:
    DrevOps\BehatSteps\Extension\ServiceContainer\BehatStepsExtension:
      login_field: mail
      text:
        username_field: edit-name
```

### Drupal Extension 6.x

Drupal Extension supports `login_field` from 6.0.0. Behat Steps 3.x has no
login settings. Its login steps log in through Drupal Extension, so the
Drupal Extension setting applies to them. Behat Steps 3.x works with Drupal
Extension 6.x from 3.8.0. Behat Steps 4.x cannot be installed with Drupal Extension.

```yaml
default:
  extensions:
    Drupal\DrupalExtension:
      login_field: mail
      text:
        username_field: edit-name
```

```php
use Behat\Config\Extension;
use Drupal\DrupalExtension\ServiceContainer\DrupalExtension;

$profile->withExtension(new Extension(DrupalExtension::class, [
  'login_field' => 'mail',
  'text' => ['username_field' => 'edit-name'],
]));
```

## Maintainers

- Christopher Herberte - [christopher-herberte](https://www.drupal.org/u/christopher-herberte)
- Greg Knaddison - [greggles](https://www.drupal.org/u/greggles)
- Andrey Postnikov - [andypost](https://www.drupal.org/u/andypost)
- Moshe Weitzman - [moshe weitzman](https://www.drupal.org/u/moshe-weitzman)
- Joshua Sedler - [Grevil](https://www.drupal.org/u/grevil)
- Julian Pustkuchen - [Anybody](https://www.drupal.org/u/anybody)
- Patrick Kenny - [ptmkenny](https://www.drupal.org/u/ptmkenny)
