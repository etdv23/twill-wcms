---
name: twill-wcms-posts
description: Work with Twill WCMS Posts, post categories and tags, public Post availability, or the After content editor. Use for Post admin fields, taxonomy listings and host Post templates.
---

# Twill WCMS Posts

## Admin and data

- In Posts, edit the translated `title`, `excerpt` and rich-text `content`. Post details hold the author, cover, template, Categories browser and Tags picker. Featured status is managed in the listing and drives [Posts Archive](../twill-wcms-blocks/references/block-types.md#posts-archive).
- Categories (`postCategories`) are a tree up to three levels deep. The `categories` browser saves ordered links on `post_post_category.position`; `Post::mainCategory()` returns the first. Use the repository/browser path to preserve order and validation.
- Tags (`postTags`) are translated, with localized slugs and a many-to-many `postTags()` relationship on Post. `post_tag_selection` is a list of `['id' => $id]` or `['name' => $name]`; the repository resolves it to unique IDs and syncs them. Use `PostTagResolver` for inline creation and matching so the picker does not create a second tag for a match.
- After content is a named block editor. Use `Post::AFTER_CONTENT_EDITOR` and `Post::AFTER_CONTENT_BLOCKS`; submitted roots must use that editor name and an allowed type. Send rich text through `PostRepository` so normalization reaches saved content, previews and revisions.

## Public routes and rendering

1. Set the app locale before resolving slugs. The host owns routes; `twill-wcms.posts.url_prefix` defaults to `blog`. Use `$post->publicUrl($locale)` for links. `null` means no URL: check publication, schedule, active translation and active slug for that locale. Do not construct a fallback URL for an unavailable Post.
2. For a tag URL use `$tag->getActiveSlug($locale)?->slug` (no fallback). Resolve the segment with `PostTag::query()->forSlug($slug)->firstOrFail()` in the active app locale. `$tag->posts()` is a relationship, so apply public Post visibility and locale filters before listing it; `PostsArchiveQuery` shows how the package selects eligible Posts.
3. Render the stored, sanitized body and the block editor separately. In Blade, use `{!! \A17\Twill\Facades\TwillUtil::parseInternalLinks($post->content ?? '') !!}` and `{!! \A17\Twill\Helpers\BlockRenderer::fromEditor($post, \Etdv\Wcms\Twill\Capsules\Posts\Models\Post::AFTER_CONTENT_EDITOR)->render() !!}`. Resolve layout through the [templates skill](../twill-wcms-templates/SKILL.md).
