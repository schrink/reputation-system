## Preferred avatar (character) gender

### Short description

Support for feminine variations of our reputation system character avatars has been added. Users can, from the settings page, select the preferred facial features of their avatar. Currently supported variations:
- `masculine`
- `feminine`

This change will reflect:
- how they see their own avatar
- how other users see their avatar

Eventual consistency is assumed for certain cached data (dashboard top character data).

**Note:** The default when the user has not selected a preferred gender value is `masculine`, matching the current behavior of the system. This default applies throughout the application (backend returns `null` when not set, frontend defaults to `masculine`).

### Media collection updates

The newly added feminine characters have the `_feminine` suffix. For each reputation score range, there is now both the default (masculine) and a feminine media collection.

The `ReputationScoreCategory` model (`app/Models/ReputationScoreCategory.php`) has been updated to support the new feminine avatar collections:

**Media Collections Registration** (`registerMediaCollections()` method):
The method registers both masculine and feminine collections:
```php
$ranges = ['1_2', '3_4', '5_6', '7_8', '9_10', '1_2_feminine', '3_4_feminine', '5_6_feminine', '7_8_feminine', '9_10_feminine'];
foreach ($ranges as $range) {
    $this->addMediaCollection("avatar_{$range}");
}
```

This results in the following media collections for each category:
- `default` (masculine)
- `avatar_1_2`, `avatar_1_2_feminine`
- `avatar_3_4`, `avatar_3_4_feminine`
- `avatar_5_6`, `avatar_5_6_feminine`
- `avatar_7_8`, `avatar_7_8_feminine`
- `avatar_9_10`, `avatar_9_10_feminine`

**Media Conversions** (`registerMediaConversions()` method):
All feminine avatar collections are included in the image conversion process, ensuring proper optimization and format conversion (to WebP) for all supported sizes (24px, 30px, 40px, 146px, 180px, 240px, 400px, 422px). The conversions are performed on the default avatar collection and all masculine and feminine avatar collections. Image conversions are dispatched to the application's queue upon image upload.


### Database
Information of users' preferred gender is stored in the `users` table, in the field `profile`, under the key `preferredGender`.

Accessed in the backend like so:
```php
$user = User::find(1);
$preferredGender = $user->profile['preferredGender'];
```

When no gender data is present, the backend returns `null`, which the frontend interprets as `masculine` (the default).


### Backend API

A new route has been added to allow users to update their preferred gender preference:

**Route**: `PUT /profile/preferred-gender` (named `rep.profile.updatePreferredGender`)

**Controller Method**: `ProfileController::updateGender()` in `app/Http/Controllers/RepScore/ProfileController.php`

The endpoint accepts a `selectedGender` field in the request body with the following validation:
- Required field
- Must be a string
- Must be one of the supported values: `masculine` or `feminine`

```php
public function updateGender(Request $request)
{
    $request->validate([
        'selectedGender' => 'required|string|in:masculine,feminine',
    ]);

    $user = Auth::user();
    $user->update([
        'profile->preferredGender' => $request->input('selectedGender'),
    ]);

    $this->invalidateUserCache($user->id);
}
```

After successfully updating the preferred gender, the user's cache is invalidated to ensure the change is reflected immediately across the application.


### Laravel Nova Admin Interface
The preferred gender can be managed through Laravel Nova in the `ReputationUser` resource (`app/Nova/ReputationUser.php`).

A `Select` field has been added to allow administrators to set or update a user's preferred gender:

```php
Select::make('Preferred Gender', 'profile->preferredGender')
    ->placeholder('Choose an option (default: "Masculine")')
    ->options([
        'masculine' => 'Masculine',
        'feminine' => 'Feminine',
    ])
    ->nullable()->onlyOnForms(),
```

This field:
- Is only visible on create/edit forms (not on index or detail views)
- Allows selecting between the supported gender options
- Is nullable, meaning administrators can leave it unset (defaults to `masculine` in the frontend)
- Updates the `profile->preferredGender` JSON field in the `users` table

#### ReputationScoreCategory Resource

The `ReputationScoreCategory` Nova resource (`app/Nova/ReputationScoreCategory.php`) has been updated to include two new panels for managing avatar images:

**Masculine Avatars Panel:**
A panel containing media fields for masculine avatar variations across all reputation score ranges (1-2, 3-4, 5-6, 7-8, 9-10).

**Feminine Avatars Panel:**
A panel containing media fields for feminine avatar variations across all reputation score ranges (1-2, 3-4, 5-6, 7-8, 9-10).

These panels allow administrators to upload and manage both masculine and feminine avatar images for each reputation score category. All media fields are nullable, allowing categories to have only masculine or only feminine avatars if needed. The panels are implemented using Laravel Nova's `Panel` component and the `AdvancedNovaMediaLibrary` package's `Media` fields.


### Middleware/Shared Data

The `HandleInertiaRequests` middleware (`app/Http/Middleware/HandleInertiaRequests.php`) has been updated to include feminine avatar URLs in the globally shared `repScoreCategories` data.

All Inertia pages now have access to both masculine and feminine avatar URLs through the `repScoreCategories` prop. Each category object includes an `avatarUrls` property with the following structure:

```php
$category->avatarUrls = [
    // default avatar
    'default' => $category->getAvatarConversionUrls(),
    
    // masculine avatars
    '1_2' => $category->getAvatarConversionUrls('1_2') ?: $category->getAvatarConversionUrls(),
    '3_4' => $category->getAvatarConversionUrls('3_4') ?: $category->getAvatarConversionUrls(),
    '5_6' => $category->getAvatarConversionUrls('5_6') ?: $category->getAvatarConversionUrls(),
    '7_8' => $category->getAvatarConversionUrls('7_8') ?: $category->getAvatarConversionUrls(),
    '9_10' => $category->getAvatarConversionUrls('9_10') ?: $category->getAvatarConversionUrls(),

    // feminine avatars
    '1_2_feminine' => $category->getAvatarConversionUrls('1_2_feminine') ?: $category->getAvatarConversionUrls(),
    '3_4_feminine' => $category->getAvatarConversionUrls('3_4_feminine') ?: $category->getAvatarConversionUrls(),
    '5_6_feminine' => $category->getAvatarConversionUrls('5_6_feminine') ?: $category->getAvatarConversionUrls(),
    '7_8_feminine' => $category->getAvatarConversionUrls('7_8_feminine') ?: $category->getAvatarConversionUrls(),
    '9_10_feminine' => $category->getAvatarConversionUrls('9_10_feminine') ?: $category->getAvatarConversionUrls(),
];
```

This data is cached using `Cache::rememberForever('rep_score_categories')` for performance, ensuring avatar URLs are available across all pages without additional database queries.


### Controller Updates

Multiple controllers have been updated to include `preferredGender` in their API responses:

**DashboardController** (`app/Http/Controllers/RepScore/DashboardController.php`):
- `getTopUsers()`: Added `preferredGender` to top users data
- `getTopCharacters()`: Added `preferredGender` to top character data for each category
- `getRecentActions()`: Added `preferredGender` to recent activity user data

**LeaderboardController** (`app/Http/Controllers/RepScore/LeaderboardController.php`):
- `indexUpdated()`: Added `preferredGender` to leaderboard user entries

All controllers return `null` when the user's `preferredGender` is not set (frontend defaults to `masculine`).


### Frontend Components

#### Avatar Component

The frontend component `Avatar.vue` (`resources/js/Components/RepScore/Avatar.vue`) now accepts the non-mandatory prop `preferredGender`. 

This prop defaults to `masculine` when no prop is passed:
```js
const props = defineProps({
    // ...,
    preferredGender: {
        type: String,
        required: false,
        validator: (value) => {
            return ['masculine', 'feminine'].includes(value)
        },
        default: 'masculine'
    },
    // ...,
}
```

The prop is validated to match the supported values. If an invalid value is passed, the `masculine` avatar will be used when determining the image's URL `rangeAndGenderKey`:

```js
const genderSuffixes = {masculine: '', feminine: '_feminine'}

const rangeAndGenderKey = rangeKey + 
    (genderSuffixes[props.preferredGender] || genderSuffixes.masculine);
```

#### SelectPreferredGender Component

A new component `SelectPreferredGender.vue` (`resources/js/Pages/RepScore/Profile/Partials/SelectPreferredGender.vue`) has been created for the profile settings page. This component provides a form interface for users to select their preferred avatar gender.

**Features:**
- Displays both masculine and feminine options with avatar previews
- Uses `RepGenderBox` components to render each option
- Tracks form changes and only enables submission when changes are detected
- Submits updates via `PUT` request to `rep.profile.updatePreferredGender` route
- Shows success message after successful update

**Props:**
- `preferredGender` (String): The user's current preferred gender selection
- `reputationScoreCategory` (Object): The user's selected reputation category (used for styling)

#### RepGenderBox Component

A new reusable component `RepGenderBox.vue` (`resources/js/Components/RepScore/RepGenderBox.vue`) displays a single gender selection option with an avatar preview.

**Features:**
- Radio button input for gender selection
- Displays avatar preview using the `Avatar` component
- Visual feedback when selected (highlighted border and background)
- Styled with category colors for consistent theming

**Props:**
- `preferredGender` (Object): Object with `value` and `title` properties
- `category` (Object): The reputation score category (for avatar and styling)
- `isSelected` (Boolean): Whether this option is currently selected
- `selectedGender` (String): The currently selected gender value

**Events:**
- `update:selectedGender`: Emitted when the user selects this gender option


### User Settings Page

The profile edit page (`resources/js/Pages/RepScore/Profile/Edit.vue`) has been updated to include a dedicated section for gender selection. Users can access this from their profile settings page.

The `SelectPreferredGender` component is integrated into the settings form, appearing alongside other profile customization options such as preferred category selection. The component receives:
- The user's current `preferredGender` from `page.props.auth.user.profile['preferredGender']` (defaults to `masculine` if not set)
- The user's selected `reputationScoreCategory` for consistent theming

The gender selection section is titled "Choose Avatar Style" and includes a description explaining that users can select their preferred avatar style. The form automatically saves changes when the user clicks "Save Changes" and only enables the save button when changes have been detected.