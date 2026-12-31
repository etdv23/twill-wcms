<?php

namespace Etdv\Wcms\Database\Seeders;

use Etdv\Wcms\Database\Seeders\Support\DemoContent;
use Etdv\Wcms\Twill\Capsules\Menus\Models\Menu;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuItemRepository;
use Etdv\Wcms\Twill\Capsules\Menus\Repositories\MenuRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;

/**
 * Run after PostSeeder and PageSeeder so linked content already exists.
 */
class MenuSeeder extends Seeder
{
    public function __construct(
        private readonly MenuRepository $menus,
        private readonly MenuItemRepository $items,
    ) {}

    public function run(): void
    {
        DemoContent::seed(function (): void {
            $this->menu('main', ['en' => 'Main navigation', 'vi' => 'Menu chính'], fn (): array => [
                $this->item(['en' => 'Home', 'vi' => 'Trang chủ'], '/', icon: 'lucide:house'),
                $this->item(['en' => 'About', 'vi' => 'Giới thiệu'], DemoContent::page('about'), [
                    $this->item(['en' => 'Our team', 'vi' => 'Đội ngũ'], DemoContent::page('team'), icon: 'lucide:users'),
                    $this->item(['en' => 'Our history', 'vi' => 'Lịch sử'], DemoContent::page('history'), icon: 'lucide:history'),
                ]),
                $this->item(['en' => 'Blocks', 'vi' => 'Khối nội dung'], DemoContent::page('blocks'), [
                    $this->item(['en' => 'Layout', 'vi' => 'Bố cục'], null, [
                        $this->item(['en' => 'Grid', 'vi' => 'Lưới'], DemoContent::page('grid')),
                        $this->item(['en' => 'Group', 'vi' => 'Nhóm'], DemoContent::page('group')),
                    ], icon: 'lucide:grid-2x2'),
                    $this->item(['en' => 'Content', 'vi' => 'Nội dung'], null, [
                        $this->item(['en' => 'Text and image', 'vi' => 'Văn bản và hình ảnh'], DemoContent::page('text-and-image')),
                        $this->item(['en' => 'Banner', 'vi' => 'Biểu ngữ'], DemoContent::page('banner')),
                        $this->item(['en' => 'Buttons', 'vi' => 'Nút bấm'], DemoContent::page('buttons')),
                    ], icon: 'lucide:type'),
                    $this->item(['en' => 'Collections', 'vi' => 'Bộ sưu tập'], null, [
                        $this->item(['en' => 'Gallery', 'vi' => 'Thư viện ảnh'], DemoContent::page('gallery')),
                        $this->item(['en' => 'Accordion', 'vi' => 'Danh sách mở rộng'], DemoContent::page('accordion')),
                        $this->item(['en' => 'Posts Archive', 'vi' => 'Danh sách bài viết'], DemoContent::page('posts-archive')),
                    ], icon: 'lucide:layers'),
                ]),
                $this->item(['en' => 'Templates', 'vi' => 'Mẫu trang'], null, [
                    $this->item(['en' => 'Full-width page', 'vi' => 'Trang rộng'], DemoContent::page('product-tour')),
                    $this->item(['en' => 'Blank page', 'vi' => 'Trang trống'], DemoContent::page('campaign')),
                    $this->item(['en' => 'Full-width post', 'vi' => 'Bài viết rộng'], DemoContent::post('a-full-width-story')),
                ]),
                $this->item(['en' => 'Blog', 'vi' => 'Blog'], '/blog'),
                $this->item(['en' => 'Contact', 'vi' => 'Liên hệ'], DemoContent::page('contact'), icon: 'lucide:mail'),
            ]);

            $this->menu('footer', ['en' => 'Footer', 'vi' => 'Chân trang'], fn (): array => [
                $this->item(['en' => 'Questions', 'vi' => 'Câu hỏi'], DemoContent::page('questions')),
                $this->item(['en' => 'Style guide', 'vi' => 'Hướng dẫn trình bày'], DemoContent::post('rich-text-style-guide')),
                $this->item(['en' => 'Email us', 'vi' => 'Gửi email'], 'mailto:hello@example.com', icon: 'lucide:mail'),
                $this->item(['en' => 'Call us', 'vi' => 'Gọi điện'], 'tel:+10000000000', icon: 'lucide:phone'),
                $this->item(['en' => 'Twill', 'vi' => 'Twill'], 'https://twillcms.com', icon: 'lucide:external-link', opensInNewTab: true),
            ]);
        });
    }

    /**
     * @param  array<string, string>  $title
     * @param  callable(): list<array<string, mixed>>  $items
     */
    private function menu(string $slug, array $title, callable $items): void
    {
        if (Menu::withTrashed()->where('slug', $slug)->exists()) {
            return;
        }

        $menu = $this->menus->create([
            'title' => $title,
            'slug' => $slug,
            'published' => true,
            'languages' => DemoContent::languages(['en', 'vi']),
        ]);

        $this->createItems($menu, $items());
    }

    /**
     * @param  array<string, string>  $label
     * @param  string|Model|null  $destination  A custom URL, content to link to, or null for a heading.
     * @param  list<array<string, mixed>>  $children
     * @return array<string, mixed>
     */
    private function item(array $label, string|Model|null $destination, array $children = [], ?string $icon = null, bool $opensInNewTab = false): array
    {
        return [
            'children' => $children,
            'fields' => [
                'label' => $label,
                'icon_key' => $icon,
                'open_in_new_tab' => $opensInNewTab,
                'languages' => DemoContent::languages(['en', 'vi']),
                ...match (true) {
                    $destination instanceof Model => ['destination_type' => 'entity', 'browsers' => ['linkables' => [DemoContent::item($destination)]]],
                    $destination === null => ['destination_type' => 'none'],
                    default => ['destination_type' => 'url', 'url' => array_fill_keys(array_keys($label), $destination)],
                },
            ],
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $items
     */
    private function createItems(Model $menu, array $items, ?Model $parent = null): void
    {
        foreach ($items as $item) {
            $created = $this->items->create($item['fields'] + ['menu_id' => $menu->getKey(), 'parent_id' => $parent?->getKey()]);

            $this->createItems($menu, $item['children'], $created);
        }
    }
}
