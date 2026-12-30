# Full height block editor

File `includes/tweaks/editor-full-height.php`. Added in 0.6.0. The file also works on its own in other projects: copy it to
`wp-content/mu-plugins/`, or include it from a theme's `functions.php` (steps at the top of the file).

## What it does

WordPress shows the block editor and the meta boxes below it as two areas, each with its own height and scrollbar. With this
tweak both have their full height and the page has one scrollbar.

- Edit screen of posts, pages and custom post types. Not the Site Editor or Widgets, and never the website.
- Only when there are meta boxes below the editor. Without them WordPress already has one scrollbar.
- An almost empty editor is 400px high (`MIN_HEIGHT` in the file).
- The "Meta Boxes" bar still opens and closes the boxes. The handle to drag the height is hidden.

## How it works

- The editor is an iframe, which can't follow its content by itself. The script measures the content (`ResizeObserver`) and
  sets the height on the editor's element. Don't use a CSS variable on `:root` for it: every change then recalculates the
  whole page. Typing speed was measured with the tweak on and off: no difference.
- The class `wptw-full-height` on `<body>` switches the CSS on. The script adds it only when it finds everything it needs, so
  if a WordPress update changes this screen, the normal layout stays.
- Sizes in `vh` are a part of the iframe's height and would make the editor grow forever. The script adds copies of those CSS
  rules in pixels, based on the browser window. If something still keeps growing, the editor stops at the window's height
  and scrolls by itself.

## Good to know

- Tablet and mobile preview and the zoomed out view keep the normal WordPress layout.
- WordPress 6.8 has no "Meta Boxes" bar on normal screens, only the drag handle, so there the boxes can only be closed one by one.
- WordPress 6.6 has no separate areas; the tweak does nothing there.
- Tested on 2026-12-30 in Chrome with WordPress 7.2, 6.8 and 6.6.
