# Duplicate posts and pages

File `includes/tweaks/duplicate-post.php`. Added in 0.4.0.

- A "Duplicate" link in the lists of posts, pages and custom post types. It makes a draft named "... (copy)" and opens it.
- Copied: content, excerpt, password, parent, order, comment setting, all categories/tags/custom taxonomies, and all custom
  fields (so also the featured image and page template). The author is the user who clicked. Comments are not copied.
- Not shown for media, for WooCommerce products (they have their own link) and for items in the Trash.
- Security: a nonce for each post, and the user must be allowed to edit the original and to create posts of that type.
