# Turn off comments

File `includes/tweaks/disable-comments.php`. Added in 0.4.0.

- Closes comments and pingbacks, hides existing comments and their number, and removes the Comments menu, the admin bar icon,
  the comments column and the comments feed link. Nothing is deleted: switch the tweak off and everything is back.
- WooCommerce products are left alone, because product reviews are comments.
- Not covered: the "Latest Comments" block or widget (remove it from the page), and reading old comments through the REST API.
