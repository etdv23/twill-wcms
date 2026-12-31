<?php

namespace Etdv\Wcms\Database\Seeders;

use Etdv\Wcms\Database\Seeders\Support\Blocks;
use Etdv\Wcms\Database\Seeders\Support\DemoContent;
use Etdv\Wcms\Database\Seeders\Support\DemoMedia;
use Etdv\Wcms\Database\Seeders\Support\DemoText;
use Etdv\Wcms\Twill\Capsules\Posts\Models\Post;
use Etdv\Wcms\Twill\Capsules\Posts\Models\PostCategory;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostCategoryRepository;
use Etdv\Wcms\Twill\Capsules\Posts\Repositories\PostRepository;
use Illuminate\Database\Seeder;

class PostSeeder extends Seeder
{
    public function __construct(
        private readonly PostRepository $posts,
        private readonly PostCategoryRepository $categories,
    ) {}

    public function run(): void
    {
        DemoContent::seed(function (): void {
            $this->seedCategories();
            $this->seedArticles();
            $this->seedHiddenPosts();
            $this->seedPostsWithBlocks();
        });
    }

    private function seedCategories(): void
    {
        $this->category('news', 'News', 'Tin tức');
        $this->category('product-updates', 'Product updates', 'Cập nhật sản phẩm', 'news');
        $this->category('releases', 'Releases', 'Phiên bản', 'product-updates');
        $this->category('guides', 'Guides', 'Hướng dẫn');
        $this->category('writing', 'Writing', 'Viết bài', 'guides');
        $this->category('events', 'Events', 'Sự kiện');
    }

    private function seedArticles(): void
    {
        $this->post('designing-a-calm-homepage', 'Designing a calm homepage', [
            'excerpt' => ['en' => 'Fewer sections, clearer headings and one thing to do next.', 'vi' => 'Ít phần hơn, tiêu đề rõ hơn và chỉ một việc cần làm tiếp theo.'],
            'title' => ['en' => 'Designing a calm homepage', 'vi' => 'Thiết kế một trang chủ nhẹ nhàng'],
            'slug' => ['en' => 'designing-a-calm-homepage', 'vi' => 'thiet-ke-mot-trang-chu-nhe-nhang'],
            'content' => [
                'en' => DemoText::article('Our old homepage tried to say everything at once. It had nine sections, four sliders and a newsletter form that nobody filled in. Last month we started again with an empty page and one rule: every section has to earn its place.', 'reading', 'layout', 'images', 'closing'),
                'vi' => DemoText::vietnameseArticle('Trang chủ cũ của chúng tôi cố gắng nói mọi thứ cùng một lúc. Tháng trước, chúng tôi bắt đầu lại từ một trang trống với một nguyên tắc duy nhất: phần nào cũng phải có lý do để tồn tại.'),
            ],
            'languages' => DemoContent::languages(['en', 'vi']),
            '_seo_title' => ['en' => 'How to design a calm homepage', 'vi' => 'Cách thiết kế một trang chủ nhẹ nhàng'],
            '_seo_description' => ['en' => 'What we removed, what we kept and why the page works better now.', 'vi' => 'Chúng tôi đã bỏ gì, giữ gì và vì sao trang hoạt động tốt hơn.'],
        ], ['guides', 'product-updates'], 'ocean', daysAgo: 1, tags: ['Design', 'Homepage'], featured: true);

        $this->post('version-3-is-here', 'Version 3 is here', [
            'excerpt' => ['en' => 'A rebuilt grid, a posts archive and buttons that link to your content.'],
            'content' => ['en' => DemoText::article('Version 3 is the largest release we have made so far. It took five months, and most of that time went into parts you will never notice, because they now simply work.', 'numbers', 'steps', 'code', 'closing')],
        ], ['releases'], 'dusk', daysAgo: 3, tags: ['Release', 'Editor'], featured: true);

        $this->post('open-studio-evening', 'Open studio evening', [
            'excerpt' => ['en' => 'Come and see how the tools are made, and bring your questions.'],
            'content' => ['en' => DemoText::article('Our doors are open on the last Thursday of the month. There will be short demonstrations, longer conversations and enough coffee for everyone.', 'steps', 'questions')],
        ], ['events'], 'sunset', daysAgo: 5, tags: ['Community'], featured: true);

        $this->post('writing-headings-people-read', 'Writing headings people read', [
            'excerpt' => ['en' => 'A heading is a promise. Here is how to keep it.'],
            'content' => ['en' => DemoText::article('Readers look at headings first and at everything else second. If the headings alone tell the story, the page is in good shape.', 'reading', 'questions', 'closing')],
        ], ['writing'], 'sand', daysAgo: 8, tags: ['Writing']);

        $this->post('a-deliberately-long-title', 'A deliberately long title that wraps over several lines to show how cards line up next to shorter neighbours', [
            'excerpt' => ['en' => 'The excerpt is long as well. It goes on for a few sentences, so you can compare the height of this card with the cards beside it. Cards in the same row should stay equally tall, whatever their text.'],
            'content' => ['en' => DemoText::article('Some titles are long, and shortening them would lose the point. This article exists to show what happens to the layout when an editor needs the space.', 'layout', 'numbers')],
        ], ['news'], 'slate', daysAgo: 11, tags: ['Design']);

        $this->post('a-note-without-a-cover', 'A note without a cover', [
            'excerpt' => ['en' => 'Not every post needs a picture. This one starts with the text.'],
            'content' => ['en' => DemoText::article('Short notes rarely come with a photograph, and hunting for one only delays them. This post has no cover image, so its card and its page both begin with the title.', 'reading', 'closing')],
        ], ['news'], null, daysAgo: 13);

        $this->post('a-post-without-an-excerpt', 'A post without an excerpt', [
            'content' => ['en' => DemoText::article('The excerpt of this post is empty, so cards show only its date and title.', 'images', 'layout')],
        ], ['product-updates'], 'forest', daysAgo: 16, tags: ['Editor']);

        $this->post('how-we-plan-our-releases', 'How we plan our releases', [
            'excerpt' => ['en' => 'Small steps, a fixed rhythm and a list of things we will not do.'],
            'content' => ['en' => DemoText::article('We ship on the first Tuesday of the month. The date never moves, but the contents do.', 'steps', 'numbers', 'questions')],
        ], ['product-updates', 'guides'], 'panorama', daysAgo: 20, tags: ['Release', 'Planning']);

        $this->post('choosing-a-cover-image', 'Choosing a cover image', [
            'excerpt' => ['en' => 'Pick a wide image with a calm background, and keep faces away from the edge.'],
            'content' => ['en' => DemoText::article('The cover is cropped to 16:9 on every page that shows it, so the middle of the image matters most.', 'images', 'steps')],
        ], ['guides'], 'portrait-coral', daysAgo: 24, tags: ['Images', 'Design']);

        $this->post('version-2-in-review', 'Version 2 in review', [
            'excerpt' => ['en' => 'What went well, what did not and what we learned from both.'],
            'content' => ['en' => DemoText::article('A year after the release, we asked everyone who worked on it to write down one thing they would do again and one thing they would not.', 'numbers', 'layout', 'closing')],
        ], ['releases'], 'square', daysAgo: 31, tags: ['Release']);

        $this->post('notes-from-the-spring-meetup', 'Notes from the spring meetup', [
            'excerpt' => ['en' => 'Forty people, six talks and one very long table.'],
            'content' => ['en' => DemoText::article('We expected twenty guests and set out twenty chairs. By seven o’clock people were sitting on the window sills, and nobody seemed to mind.', 'questions', 'images')],
        ], ['events'], 'forest', daysAgo: 45, tags: ['Community']);

        $this->post('editing-as-a-team', 'Editing as a team', [
            'excerpt' => ['en' => 'How to share a page without stepping on each other’s toes.'],
            'content' => ['en' => DemoText::article('Two editors can improve a text. Five can ruin it. The difference lies in who decides, and when.', 'steps', 'reading', 'questions')],
        ], ['writing', 'guides'], 'dusk', daysAgo: 60, tags: ['Writing', 'Planning']);
    }

    private function seedHiddenPosts(): void
    {
        $content = ['en' => DemoText::article('Visitors must not see this post.', 'reading')];

        $this->post('hidden-draft', 'Hidden: draft', ['published' => false, 'content' => $content], ['news'], 'slate', daysAgo: 1);
        $this->post('hidden-scheduled', 'Hidden: scheduled', ['publish_start_date' => now()->addYear()->toDateTimeString(), 'content' => $content], ['news'], 'slate', daysAgo: 0);
        $this->post('hidden-expired', 'Hidden: expired', ['publish_end_date' => now()->subDay()->toDateTimeString(), 'content' => $content], ['news'], 'slate', daysAgo: 90);
        $this->vietnameseOnlyPost($content['en']);
    }

    /**
     * Twill always publishes the first language of a new entry, so English is switched off in a second save.
     * Without Vietnamese, Twill would publish the English version, so the post is left out.
     */
    private function vietnameseOnlyPost(string $english): void
    {
        if (! in_array('vi', getLocales(), true) || DemoContent::exists(Post::class, 'chi-co-tieng-viet')) {
            return;
        }

        $fields = [
            'title' => ['en' => 'Hidden: Vietnamese only', 'vi' => 'Chỉ có tiếng Việt'],
            'slug' => ['en' => 'hidden-vietnamese-only', 'vi' => 'chi-co-tieng-viet'],
            'content' => ['en' => $english, 'vi' => DemoText::vietnameseArticle('Bài viết này chỉ được đăng bằng tiếng Việt.')],
            'publish_start_date' => now()->subDays(2)->toDateTimeString(),
            'browsers' => ['categories' => [DemoContent::item(DemoContent::category('news'))]],
        ];

        $post = $this->posts->create($fields + ['published' => false, 'languages' => DemoContent::languages(['en', 'vi'])]);
        $this->posts->update($post->getKey(), $fields + ['published' => true, 'languages' => DemoContent::languages(['vi'])]);
    }

    /**
     * Seed these last so the after-content blocks can link to earlier Posts.
     */
    private function seedPostsWithBlocks(): void
    {
        $width = 'max-w-5xl';

        $this->post('rich-text-style-guide', 'Rich text style guide', [
            'excerpt' => ['en' => 'Every heading, list, quote and image the editor can produce, in one post.'],
            'content' => ['en' => DemoText::styleGuide()],
        ], ['guides'], null, daysAgo: 2, tags: ['Editor', 'Writing']);

        $this->post('blocks-after-the-article', 'Blocks after the article', [
            'excerpt' => ['en' => 'An article can end with images, questions, related posts and a call to action.'],
            'content' => ['en' => DemoText::article('A post is mostly text, but it does not have to stop there. Below this article you will find every block that can follow one.', 'layout', 'closing')],
            'blocks' => Blocks::inEditor(Post::AFTER_CONTENT_EDITOR, [
                Blocks::image('panorama', '<p>An Image block with a caption.</p>', Blocks::padding('image', 8, 4)),
                Blocks::grid([
                    Blocks::column([Blocks::text('<h3>In a Grid</h3><p>Text and images can sit side by side below the article.</p>')], 6),
                    Blocks::column([Blocks::image('forest')], 6),
                ], ['html_classes' => $width] + Blocks::padding('grid', 8, 4)),
                Blocks::group([
                    Blocks::text('<h3>In a Group</h3><p>A coloured panel suits a summary or a note from the author.</p>'),
                ], ['group_background_mode' => 'solid', 'group_background_color' => '#F1F5F9', 'group_border_radius' => 'xl', 'html_classes' => $width] + Blocks::padding('group', 8, 8)),
                Blocks::accordion([
                    ['Can a post have several of these blocks?', '<p>Yes, in any order and as many as you like.</p>'],
                    ['Do the blocks replace the text?', '<p>No. They always follow it.</p>'],
                ], ['accordion_html_classes' => 'max-w-3xl'] + Blocks::padding('accordion', 8, 4)),
                Blocks::postsArchive('category', 'Related guides', '<p>The newest posts in Guides. This post never lists itself.</p>', category: DemoContent::category('guides'), count: 3, settings: ['posts_archive_html_classes' => $width] + Blocks::padding('posts_archive', 8, 4)),
                Blocks::banner([
                    'banner_title' => 'Enjoyed this article?',
                    'banner_subtitle' => 'There are more where it came from.',
                    'banner_content_alignment' => 'center',
                    'banner_html_classes' => $width,
                    'banner_border_radius' => '2xl',
                ], [Blocks::button('Read the next one', DemoContent::post('designing-a-calm-homepage'), ['style' => 'primary', 'radius' => 'full'])], gradient: ['#0F766E', '#1E3A8A']),
                Blocks::buttonsGroup([
                    Blocks::button('All posts', '/blog', ['icon_key' => 'lucide:newspaper']),
                    Blocks::button('Version 3', DemoContent::post('version-3-is-here'), ['style' => 'link', 'icon_key' => 'lucide:arrow-right', 'icon_position' => 'right']),
                ], ['buttons_group_alignment' => 'center'] + Blocks::padding('buttons_group', 8, 4)),
            ]),
        ], ['guides'], 'sand', daysAgo: 4, tags: ['Editor', 'Blocks']);

        $this->post('a-full-width-story', 'A full-width story', [
            'template' => 'full-width',
            'excerpt' => ['en' => 'The Full-width template lets the cover and the text use the whole screen.'],
            'content' => ['en' => DemoText::article('This post uses the Full-width template. Compare it with a normal post to see how the cover, the text and the images change.', 'images', 'layout', 'numbers')],
        ], ['news'], 'panorama', daysAgo: 7, tags: ['Design', 'Templates']);

        $this->post('a-story-on-a-blank-page', 'A story on a blank page', [
            'template' => 'blank',
            'excerpt' => ['en' => 'The Blank template hides the header and the footer.'],
            'content' => ['en' => DemoText::article('This post uses the Blank template, which hides the header and the footer of the site.', 'reading', 'closing')],
        ], ['news'], 'sunset', daysAgo: 9, tags: ['Templates']);
    }

    private function category(string $slug, string $english, string $vietnamese, ?string $parent = null): void
    {
        if (DemoContent::exists(PostCategory::class, $slug)) {
            return;
        }

        $this->categories->create([
            'title' => ['en' => $english, 'vi' => $vietnamese],
            'slug' => ['en' => $slug, 'vi' => str($vietnamese)->slug()->toString()],
            'published' => true,
            'parent_id' => $parent ? DemoContent::category($parent)->getKey() : null,
            'languages' => DemoContent::languages(['en', 'vi']),
        ]);
    }

    /**
     * @param  array<string, mixed>  $fields
     * @param  list<string>  $categories  Slugs; the first is the main category.
     * @param  list<string>  $tags
     */
    private function post(string $slug, string $title, array $fields, array $categories, ?string $cover, int $daysAgo, array $tags = [], bool $featured = false): void
    {
        if (DemoContent::exists(Post::class, $slug)) {
            return;
        }

        $this->posts->create($fields + [
            'title' => ['en' => $title],
            'slug' => ['en' => $slug],
            'published' => true,
            'featured' => $featured,
            'publish_start_date' => now()->subDays($daysAgo)->toDateTimeString(),
            'author' => 'Demo author',
            'languages' => DemoContent::languages(),
            'browsers' => ['categories' => array_map(static fn (string $category): array => DemoContent::item(DemoContent::category($category)), $categories)],
            'post_tag_selection' => array_map(static fn (string $tag): array => ['name' => $tag], $tags),
            'medias' => $cover === null ? [] : ['cover' => DemoMedia::field([$cover], ['default' => ['name' => 'default', 'ratio' => 16 / 9]])],
        ]);
    }
}
