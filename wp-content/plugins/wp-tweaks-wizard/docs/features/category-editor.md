# Visual editor for category descriptions

Slug `category-editor`. Added in 0.2.0. Works on **Posts > Categories**, in the add form and the edit form.

## File

`includes/tweaks/category-editor.php`: everything, including the CSS and JavaScript.

## How it works

- The editor (`wp.editor.initialize()`) is started on WordPress's own Description box, so saving is still done by WordPress.
- WordPress saves the add form in the background. The script copies the editor's text to the box before that, and empties
  the editor after a category is added. After an error the text stays.
- WordPress normally removes headings, lists and images from descriptions. For categories this tweak allows the same safe HTML
  as in posts (`wp_filter_post_kses`); scripts are still removed. Other taxonomies keep the rule they had.
- **Rank Math** has its own editor on the edit form and removes the normal box, so there Rank Math's editor is used.
  This tweak then adds the editor to the add form only.
- Rank Math also replaces the WordPress rule with one that breaks links and images when a description is saved
  (seen in Rank Math 1.0.285). For categories this tweak corrects that, in both forms.
- **Add Media** is shown only to users who may upload files. Users who turned the visual editor off in their profile get
  the Code editor only.

## Good to know

- The description is visible on the website only if the theme shows it on category pages.
- After switching the tweak off, saved formatting stays until that category is saved again; WordPress then removes it.
- Only categories, not tags or custom taxonomies.
