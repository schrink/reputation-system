# Reputation System update - 28.11.2025
### Preferred gender

To improve the inclusivity of the reputation system, a "select preferred gender" feature has been added, which is intended to allow users to select the preferred facial features of their avatar.

The preferrence selection is stored in the `users` table, in the field `profile`, under the key `gender`.

```php
User::find(1);
$user->getPreferredGender();
```

To ensure backward compatibility, if a user does not have this attribute set in the profile cell, this method will default to 'masculine', and any user viewing their selected gender will see the option "masculine" selected.

In the event that a user selects 'feminine', feminine characters will be loaded for this user.
