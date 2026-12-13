# Pinnit user guide

A plain-language guide for WordPress site administrators. No coding knowledge is needed for anything in this guide. Where a technical term is unavoidable, it is explained the first time it appears.

Pinnit lets your visitors keep a personal **wishlist** — a private list of posts, pages, or products they want to remember. Visitors pin items with a button and see their list on a page you choose.

---

## 1. Install and activate

1. In your WordPress admin, go to **Plugins → Add New → Upload Plugin**.
2. Upload the `pinnit.zip` file and click **Install Now**.
3. Click **Activate**.

Pinnit is now active, but nothing is visible on your site yet — you decide where the button and the list appear (step 2).

**Upgrading from an older version:** deactivate nothing; installing the new version over the old one keeps all wishlists.

## 2. Add the button and the list

![A wishlist page with the pin button, the item count, and the visitor's list](screenshots/wishlist-page.png)

A wishlist needs two things on your site: a **pin button** (visitors click it to save an item) and a **list** (where saved items are shown). You can add both to any page or post.

### Option A — the block (recommended, works in the block editor)

1. Edit the page where the wishlist should live (for example, a new page called "My wishlist").
2. Click the **+** (Add block) button and search for **Pinnit**.
3. Insert the **Pinnit list** block. This shows the visitor's saved items, with a pin button for the current page and a share box if you enable those.
4. Save the page.

### Option B — shortcodes (works in any editor)

Shortcodes are small text tags in square brackets that WordPress replaces with content when the page is viewed. Add them in a Shortcode block or directly in text:

| What | Shortcode | Example |
| --- | --- | --- |
| Pin button for the current post | `[pinnit_button]` | `[pinnit_button]` |
| Pin button for a specific post | `[pinnit_button item_id="123"]` | `[pinnit_button item_id="123"]` |
| The visitor's wishlist | `[pinnit_list]` | `[pinnit_list share_box="yes" show_count="yes"]` |

The list shortcode accepts three optional attributes:

- `per_page` — how many items show per page (default `20`, maximum `100`).
- `share_box` — `yes` shows the "Share list" box (see section 5). Default `no`.
- `show_count` — `yes` shows a "Total items: N" line above the list. Default `no`.

### Where the button appears automatically

Instead of placing a button on every post, you can have Pinnit add it for you: in **Settings → Pinnit**, turn on **"Add the wishlist button to posts automatically"**. The button is then appended to every single post (never to pages), and it is skipped on any post where you already placed a button with a shortcode or block — nothing ever appears twice.

## 3. Choose what visitors can pin

![The Pinnit settings screen: setup steps, guest and sharing toggles, pinnable content types, and button appearance](screenshots/settings-screen.png)

In **Settings → Pinnit**, under **"Where the wishlist button appears"**, tick the content types visitors may pin — for example Posts, Pages, and (if you run WooCommerce) Products.

Notes:

- A pin on an item of a type you later untick stays stored but disappears from public lists until you tick the type again.
- Deleted or unpublished items never appear in lists, but they keep their place in the owner's saved count.

## 4. Guest wishlists

In **Settings → Pinnit**, **"Allow guest wishlists"** (on by default) decides whether **logged-out visitors** can keep a list.

- **On:** anyone can pin. The guest's list is kept privately in their own browser (a small cookie, valid for 30 days) — no account, no email address, nothing stored on your server that identifies them.
- **Off:** only logged-in members of your site can keep wishlists. Logged-out visitors see a friendly "Log in to use wishlists" button instead.

Guest lists survive page reloads and return visits from the same browser within 30 days. Clearing browser cookies removes the guest list; guests can also erase it themselves with the **"Clear list"** button on the list (see section 6).

## 5. Sharing a wishlist

When **"Enable wishlist sharing"** is on and the list was placed with `share_box="yes"` (or the block's share option), owners see a **Share list** box above their list.

- **Create link** makes a private, read-only link. Anyone who has it can *view* the list — they can never change it, and they cannot see who owns it.
- **Disable sharing** invalidates the link immediately. Old links then show "This wishlist link is not valid."

If **"Enable wishlist sharing"** is off in the settings, the share box is hidden for everyone.

## 6. Privacy, retention, and data removal

- **Logged-in users:** their wishlist belongs to their WordPress account. Site admins can export or erase a user's wishlist with the standard WordPress personal-data tools (**Tools → Export Personal Data** / **Erase Personal Data**).
- **Guests:** their list lives in a browser cookie for 30 days, then expires. Guests can erase their list at any time with the **Clear list** button shown with their list.
- **Deactivation** (deactivating the plugin in Plugins) never deletes any data. Wishlists and settings stay in the database.
- **Uninstall** (deleting the plugin) is the only point where data is removed. By default, uninstalling keeps the data; if **"Delete all data on uninstall"** is turned on in Settings → Pinnit, uninstalling permanently removes every wishlist and all Pinnit settings.

## 7. Make the button match your theme

Pinnit's button carries the shared WordPress class `wp-element-button`, so most modern (block) themes style it automatically to match the rest of the site.

If your theme doesn't style the button the way you want — or you use a classic theme or a page builder with its own button class — add that class in **Settings → Pinnit → "Button appearance" → Button CSS classes**:

1. Find your theme's button class (for example, ask your theme developer, or look for a class like `button`, `btn`, or `elementor-button` in your theme's documentation).
2. Enter it in **Button CSS classes**, separated by spaces if there is more than one: `btn btn-primary`.
3. Click **Save changes**. Every wishlist button on your site now also carries that class — the pin/unpin button and all buttons inside the wishlist list — so your theme's button styles apply.

You can also change what the buttons look like and say:

- **Button icon**: choose the heart (default), the pin, or **No icon** for a text-only button. The heart and pin fill in when an item is pinned.
- **Button labels**: replace the wording of any button — "Add to wishlist", "Remove", "Clear list", and the others. Leave a field empty to keep Pinnit's standard wording in your site's language; translations keep working. This is also how you translate or reword the buttons for a specific audience.

For finer control, a developer can target the classes Pinnit always keeps: `pinnit-button` (plus `is-pinned` when an item is pinned). Invalid input is removed automatically on save; Pinnit's own classes can never be removed by accident.

## 8. What visitors experience

- **Pin something:** the visitor clicks "Add to wishlist" on a post. The button changes to "Remove from wishlist" and confirms the change.
- **See the list:** the page with the `[pinnit_list]` shortcode or block shows their saved items with links back to each one.
- **Without JavaScript:** the button and list still work — Pinnit shows a server-rendered version with the same information, so nothing is unusable when scripts are blocked.
- **Screen readers:** button state ("pressed"), list changes, and share updates are announced automatically.

## 9. Troubleshooting

**The button doesn't appear on posts.**
Check three things: (1) "Add the wishlist button to posts automatically" is on, or a `[pinnit_button]` shortcode/block is placed; (2) the post type is ticked under "Pinnable content types"; (3) the viewer is allowed to pin — when guests are disabled, logged-out visitors see only a log-in prompt.

**The list is always empty.**
The list shows *each visitor's own* items. A visitor must pin items first, on the same browser. If you are testing as a guest, do not switch browsers or clear cookies between pinning and viewing.

**Guests lose their lists.**
Guest lists are browser cookies; they disappear after 30 days, when cookies are cleared, or in private/incognito browsing after the window closes. For a permanent list, visitors need a user account.

**The share link shows "not valid".**
The owner disabled sharing, or the link was mistyped. The owner can create a fresh link from the share box.

**A caching plugin or CDN shows the wrong list.**
Pages that contain a `[pinnit_list]` (or the block) are personal to each visitor and must not be served from a full-page cache for logged-out traffic. Exclude the wishlist page from your cache, or configure your cache plugin to bypass pages containing `pinnit`.

**The button doesn't match my theme's style.**
See section 7: add your theme's button class in **Button CSS classes**. If the result still looks wrong, check with your theme developer which class styles buttons on your site.

**Pin buttons render twice on a post.**
You have both the automatic insertion and a shortcode/block on the same post. Pinnit prevents this automatically for content placed in the post body; if you see doubles from a theme template, remove one of the two sources.

**JavaScript is disabled in the visitor's browser.**
Nothing breaks: the pin button and the list work in a simplified, server-rendered mode, and the page loads no Pinnit scripts at all.

## 10. FAQ

**Does Pinnit work with WooCommerce products?**
Yes. Tick "Product" (WooCommerce must be active) under "Pinnable content types", then place the button/list as usual.

**Can visitors pin items from the blog index or category pages?**
Pin buttons are for single items. Place `[pinnit_button]` inside the loop of a template, or use the automatic insertion, which targets single posts.

**Do guests need an email address?**
No. Guest lists are anonymous and stored in the visitor's browser.

**Can two people share one wishlist?**
Not directly. Each account (or browser) has its own list; use a share link to let others *view* a list.

**What happens to wishlists if I stop using Pinnit?**
Deactivating the plugin keeps everything. Uninstalling keeps everything too, unless "Delete all data on uninstall" was switched on.

**Where is the data stored?**
In your own WordPress database. Nothing is sent to external services.
