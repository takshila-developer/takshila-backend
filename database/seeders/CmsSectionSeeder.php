<?php

namespace Database\Seeders;

use App\Models\CmsSection;
use Illuminate\Database\Seeder;

class CmsSectionSeeder extends Seeder
{
    /**
     * Seeds the `new-home` page with its current (pre-CMS) content, so switching the
     * frontend over to the CMS API is a no-op visually. Re-running this seeder is safe
     * for sections that haven't been hand-edited in the admin yet (updateOrCreate), but
     * NOTE: it will overwrite any admin edits already made to a given section_key.
     */
    public function run(): void
    {
        $page = CmsSection::PAGE_NEW_HOME;

        foreach ($this->sections() as $sectionKey => $data) {
            CmsSection::updateOrCreate(
                ['page' => $page, 'section_key' => $sectionKey],
                ['data' => $data, 'is_active' => true]
            );
        }
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function sections(): array
    {
        $engagementRings = [
            ['name' => 'Pavé Half-Eternity Band', 'detail' => 'Yellow gold · $1,280', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/1311fa35b737d80eac293c674945c4c9a45df564?width=600', 'badge' => null],
            ['name' => 'Round Solitaire', 'detail' => 'White gold · $1,650', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/1c0080f38ff7698a64847c624c223f4e774539f7?width=600', 'badge' => null],
            ['name' => 'Pear Bypass Solitaire', 'detail' => 'White gold · $1,390', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/3e7963338b92ad512ec268f6911b3803294272cc?width=600', 'badge' => 'New'],
            ['name' => 'Ruby Halo Ring', 'detail' => 'Yellow gold · $2,450', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/4b3c307eaa89624ac756f93ea3152a2be54a6f07?width=600', 'badge' => null],
        ];
        $engagementCampaign = [
            'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/1fe1e04cf7b1d23435af693d912016972d1c5174?width=600',
            'heading' => 'One stone, forever.',
            'subcopy' => '14K & 18K solid gold · lab-grown diamonds',
        ];
        $communityImages = [
            'https://api.builder.io/api/v1/image/assets/TEMP/68674ae06a5661984a046085b6e90c08eb9f2720?width=512',
            'https://api.builder.io/api/v1/image/assets/TEMP/14a0d7a4738fc226d661f6d8ba6bb77ea8b60c0c?width=512',
            'https://api.builder.io/api/v1/image/assets/TEMP/d51fa133cdc3fee1cf031c02fbf92a988044f4e4?width=512',
            'https://api.builder.io/api/v1/image/assets/TEMP/590a14c68a7dbfdd2647d852a7f83401edaeef56?width=512',
            'https://api.builder.io/api/v1/image/assets/TEMP/2b32ce95cb43d56f0614b29081cf05525823a08a?width=512',
        ];

        return [
            'nav_links' => [
                'items' => [
                    ['label' => 'Shop', 'href' => '/shop'],
                    ['label' => 'Design Studio', 'href' => '/design-studio'],
                    ['label' => 'My Activity', 'href' => '/my-activity'],
                    ['label' => 'How Takshila Works', 'href' => '/how-takshila-works'],
                ],
                'logo_image' => '/assets/Takshila.png',
                'upload_design_label' => 'Upload Design',
            ],

            'promo_banner' => [
                'message' => 'Made to order · Ships within 15 days of your CAD approval (US)',
            ],

            'hero' => [
                'heroEyebrow' => 'Takshila Design Studio',
                'heroHeadingLine' => 'Imagine it. We’ll make it.',
                'heroSubcopy' => 'Fine jewelry designed by you with AI, hand-crafted and shipped within 15 days of your CAD approval.',
                'heroImage' => 'https://api.builder.io/api/v1/image/assets/TEMP/17b0e866d41507ab7951b5c0f408793f3a37bee9?width=2880',
                'heroVideo' => '',
                'heroPrimaryCta' => ['label' => 'Start designing', 'href' => '/design-studio'],
                'heroSecondaryCta' => ['label' => 'Shop ready designs', 'href' => '/shop'],
                'heroMarquee' => [
                    'GIA & IGI certified',
                    'Hand-crafted to order',
                    'Standard insured shipping included',
                    'One free resize within 1 year',
                    'Named artisans',
                ],
            ],

            'trust_strip' => [
                'items' => [
                    ['title' => 'GIA & IGI certified', 'detail' => 'Lab-grown diamonds only'],
                    ['title' => 'Hand-crafted to order', 'detail' => 'Ships within 15 days of your CAD approval'],
                    ['title' => 'Standard insured shipping included', 'detail' => 'Within the US'],
                    ['title' => 'One free resize within 1 year', 'detail' => 'Returns within 30 days for a wrong or defective piece'],
                    ['title' => 'Named artisans', 'detail' => 'See who designed and made your piece'],
                ],
            ],

            'prompt_studio' => [
                'eyebrow' => '01 · Blank canvas customization',
                'heading_line1' => 'Describe any piece.',
                'heading_line2' => 'We’ll hand-craft it.',
                'subcopy' => 'Design with AI in plain words. Our design team perfects it, then we make it in our own studio, just for you.',
                'placeholder' => 'Describe your piece — e.g. a butterfly ring with a diamond, in rose gold…',
                'ideas' => ['Initial pendant in rose gold', 'Oval solitaire, hidden halo', 'Huggies with tiny emeralds'],
                'upload_sketch_label' => 'or upload a sketch',
                'how_it_works_label' => 'How it works',
                'steps' => [
                    ['number' => '01', 'title' => 'Your words', 'copy' => 'Describe it, or upload a sketch or photo.', 'image' => null],
                    ['number' => '02', 'title' => 'Your design', 'copy' => 'Our design studio generates it in 2D & 3D.', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/46702725e8173fbc2f176b94be9be6a96662aaca?width=224'],
                    ['number' => '03', 'title' => 'Your piece', 'copy' => 'Hand-crafted, hallmarked and shipped within 15 days of your CAD approval.', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/4c1035ba39c78126f9fd99a138bbc8d37b2447d4?width=224'],
                ],
            ],

            'categories' => [
                'eyebrow' => 'Shop by category',
                'heading' => 'Start with a category. Make it yours.',
                'items' => [
                    ['label' => 'Rings', 'count' => '140+ designs', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/7d6704a1bf1fc06aa5a7dd0a452c846d1a00ae0d?width=696'],
                    ['label' => 'Earrings', 'count' => '120+ designs', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/9cce81207b87132cfda824f6a0369595b8e274cb?width=696'],
                    ['label' => 'Necklaces', 'count' => '90+ designs', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/c1a5fd57dc0e5433ce20637285f68a1709f1f647?width=696'],
                    ['label' => 'Pendants', 'count' => '110+ designs', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/eb2586c7816981d2b42aa967f94a84b90ebb49db?width=696'],
                    ['label' => 'Bracelets', 'count' => '80+ designs', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/a0aec7389b59c267fe9e6cb147a75e605ac97963?width=696'],
                    ['label' => 'Cufflinks', 'count' => '30+ designs', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/a0aec7389b59c267fe9e6cb147a75e605ac97963?width=696'],
                    ['label' => 'Anklets', 'count' => '40+ designs', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/a0aec7389b59c267fe9e6cb147a75e605ac97963?width=696'],
                    ['label' => 'Brooches', 'count' => '25+ designs', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/a0aec7389b59c267fe9e6cb147a75e605ac97963?width=696'],
                    ['label' => 'Charms', 'count' => '60+ designs', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/a0aec7389b59c267fe9e6cb147a75e605ac97963?width=696'],
                ],
            ],

            'halloween' => [
                'day' => [
                    'eyebrow' => 'Halloween · Oct 24 – 31',
                    'heading' => 'Treats, not tricks.',
                    'copy' => 'Free engraving and a Halloween gift box on every piece designed this week.',
                    'products_heading' => 'The Halloween picks',
                ],
                'night' => [
                    'eyebrow' => 'After dark · Oct 24 – 31',
                    'heading_line1' => 'Something wicked',
                    'heading_line2' => 'this way shines.',
                    'copy' => 'The lights are out — only the gold still glows. Free engraving and a coffin-black gift box on every piece designed before midnight on the 31st.',
                    'products_heading' => 'The midnight picks',
                ],
                'shop_edit_label' => 'Shop the edit',
                'products' => [
                    ['name' => 'Harvest Ruby Ring', 'price' => '$420', 'detail' => '14K gold · ruby', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/0654c5624e9f22067be07690ea24da3f70fe6e1f?width=592', 'badge' => 'FREE ENGRAVING'],
                    ['name' => 'Maple Leaf Set', 'price' => '$680', 'detail' => '14K gold · garnets', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/bd6a67655f8911712a588b4befec9cf9fd9e9d8d?width=592', 'badge' => 'GIFT BOX'],
                    ['name' => 'Autumn Leaf Drops', 'price' => '$540', 'detail' => '14K rose gold · garnets', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/f9428b24104a53c21440a8d0ad7fb85e5e34a6e1?width=592', 'badge' => null],
                    ['name' => 'Ember Charm Bracelet', 'price' => '$460', 'detail' => '14K gold · garnet & citrine', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/a70e94076abc4822633d341218bf17b9d0344fc2?width=592', 'badge' => null],
                ],
                'pumpkin_pick' => [
                    'messages' => [
                        'idle' => 'Three pumpkins. One hides a treat. Tap one, if you dare.',
                        'treat' => 'You found a treat! Enjoy a little Halloween magic.',
                        'trick' => 'Trick! Try another pumpkin for a treat.',
                    ],
                    'art' => [
                        'idle' => 'https://framerusercontent.com/images/xL2WGTZ2Sk9M5wnjbgSs0vySnLw.svg',
                        'lit' => 'https://framerusercontent.com/images/Utdtp2RuA2MFdXTT1qciLtzp8.svg',
                    ],
                ],
                'spell_panel' => [
                    'eyebrow' => 'Design a spell',
                    'heading_line1' => 'Conjure something',
                    'heading_line2' => 'only you could wish for.',
                    'pot_image' => '/assets/Cauldron.png',
                    'prompt_example' => 'a bat-wing ear cuff in rose gold, with one tiny ruby',
                    'cta_label' => 'Design it',
                    'quick_prompts' => ['Spider-web pendant', 'Crescent moonstone ring', 'Ghost charm in white gold'],
                ],
            ],

            'gift_edit' => [
                'eyebrow' => 'THE GIFT EDIT',
                'heading_line1' => 'Gifts,',
                'heading_line2' => 'made only once.',
                'subcopy' => 'Made to order for one person, gift-wrapped, with a handwritten note.',
                'tabs' => ['For Her', 'For Him', 'For Yourself', 'For the Couple'],
                'products' => [
                    ['name' => 'Initial Bar Pendant', 'price' => '$260', 'detail' => '14K gold · your letter', 'tag' => 'Engravable', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/ab722fc225d47329a11a8ad96bc6a80d7d1be6cb?width=592'],
                    ['name' => 'Love Knot Studs', 'price' => '$340', 'detail' => '14K rose gold', 'tag' => null, 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/795a04105dd97b5ac9ab9817be81ea686f99b722?width=592'],
                    ['name' => 'Classic Gold Hoops', 'price' => '$290', 'detail' => '14K gold · 20 mm', 'tag' => null, 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/18eca0ee469cdfed5da0452eb3015eee2815c090?width=592'],
                    ['name' => 'Twist Hoops', 'price' => '$360', 'detail' => '14K gold · rope twist', 'tag' => 'New', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/51caa69db7fdeae68a44398ba307ffabdcb0bae4?width=592'],
                    ['name' => 'Heart Studs', 'price' => '$190', 'detail' => '14K gold · polished', 'tag' => null, 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/46d2f0219ea3c2a74cffc2933950dee20ae8fff8?width=592'],
                ],
                'services' => [
                    ['icon' => 'gift', 'label' => 'Gift-wrapped + handwritten note'],
                    ['icon' => 'engraving', 'label' => 'Free engraving'],
                    ['icon' => 'delivery', 'label' => 'Ships within 15 days of your CAD approval'],
                    ['icon' => 'returns', 'label' => 'Returns within 30 days for a wrong or defective piece'],
                ],
                'cta_label' => 'View all gifts',
            ],

            'compare_cards' => [
                'eyebrow' => 'The Takshila difference',
                'heading_line1' => 'Most jewelers sell you a design.',
                'heading_line2' => 'We make yours.',
                'subcopy' => 'Three things custom jewelry usually costs you, and what you get here instead.',
                'cta_label' => 'Start designing',
                'items' => [
                    [
                        'index' => '01', 'topic' => 'Your design',
                        'elsewhereImage' => '/assets/ElsewhereDesign.png', 'takshilaImage' => '/assets/TakshilaDesign.png',
                        'elsewhereTitle' => 'Choose from a catalogue.', 'elsewhereText' => 'Hundreds of designs, shared by thousands.',
                        'takshilaTitle' => 'A blank canvas.', 'takshilaText' => 'Your idea — designed with you, made once.',
                    ],
                    [
                        'index' => '02', 'topic' => 'Delivery',
                        'elsewhereImage' => '/assets/ElsewhereDelivery.png', 'takshilaImage' => '/assets/TakshilaDelivery.png',
                        'elsewhereTitle' => 'Wait six to eight weeks.', 'elsewhereText' => 'Custom orders join a long workshop queue.',
                        'takshilaTitle' => 'Fifteen days.', 'takshilaText' => 'Designed, crafted, certified — at your door.',
                    ],
                    [
                        'index' => '03', 'topic' => 'The experience',
                        'elsewhereImage' => '/assets/ElsewhereExperience.png', 'takshilaImage' => '/assets/TakshilaExperience.png',
                        'elsewhereTitle' => 'See it on delivery day.', 'elsewhereText' => 'No updates, no say in the details.',
                        'takshilaTitle' => 'Every step, with you.', 'takshilaText' => 'Approve the CAD, pick your stone, watch it made.',
                    ],
                ],
            ],

            'review' => [
                'rating' => 5,
                'quote' => 'I described the ring my grandmother wore. Fifteen days later, I proposed with it.',
                'attribution' => 'James R. · New York · 4.9 / 5 from 1,200+ reviews',
            ],

            'experience_carousel' => [
                'eyebrow' => 'The Takshila Experience',
                'heading' => 'From a few words to a piece you can hold.',
                'steps' => [
                    ['label' => 'Idea', 'title' => ['It starts with ', 'your words.'], 'body' => 'Describe it, sketch it, or send a photo of something you love. No design skills — just the piece you can’t stop thinking about.', 'duration' => 6000],
                    ['label' => 'Design', 'title' => ['Our team refines it ', 'with you.'], 'body' => 'Our design team takes your idea and shapes it with you, detail by detail, until it feels exactly right.', 'duration' => 6000],
                    ['label' => 'CAD', 'title' => ['Approve it ', 'in 3D.'], 'body' => 'See your piece as a 3D model and approve the CAD before anything is made.', 'duration' => 6000],
                    ['label' => 'Gemstone', 'title' => ['Pick your ', 'stone.'], 'body' => 'Choose lab-grown stones, always disclosed, hand-selected for your piece.', 'duration' => 6000],
                    ['label' => 'Crafting', 'title' => ['Hand-crafted in ', 'our studio.'], 'body' => 'Made to order in our own studio, just for you, and made once.', 'duration' => 6000],
                    ['label' => 'Certified', 'title' => ['Hallmarked and ', 'certified.'], 'body' => 'Every piece is hallmarked and certified before it leaves the studio.', 'duration' => 6000],
                    ['label' => 'Delivered', 'title' => ['At your door in ', '15 days.'], 'body' => 'Insured and delivered to you, from first words to a piece you can hold.', 'duration' => 6000],
                ],
            ],

            'engagement' => [
                'eyebrow' => 'Engagement rings',
                'heading' => 'Made to propose, made to keep.',
                'tab_products' => [
                    ['label' => 'Solitaire', 'items' => $engagementRings, 'campaign' => $engagementCampaign],
                    ['label' => 'Toi et Moi', 'items' => $engagementRings, 'campaign' => $engagementCampaign],
                    ['label' => 'Bridal Sets', 'items' => $engagementRings, 'campaign' => $engagementCampaign],
                ],
                'campaign' => $engagementCampaign,
                'cta_label' => 'Shop all engagement rings',
            ],

            CmsSection::SECTION_ENGAGEMENT_RINGS_BANNER => [
                'heroImage' => 'https://api.builder.io/api/v1/image/assets/TEMP/1fe1e04cf7b1d23435af693d912016972d1c5174?width=600',
                'heroVideo' => '',
                'eyebrow' => 'Engagement rings',
                'heading' => 'Shop Engagement Rings',
                'designCtaLabel' => 'Design your own',
                'designCtaHref' => '/design-studio',
                'shopCtaLabel' => 'Shop the rings',
                'shopCtaHref' => '/shop/engagement-rings',
            ],

            CmsSection::SECTION_CHRISTMAS_LOOKBOOK => [
                'eyebrow' => 'THE CHRISTMAS LOOKBOOK',
                'heading' => 'Shop the Christmas Look',
                'instructions' => "Hover over or tap a dot to see the piece.\nEverything here is made to order in 14k gold.",
                'looks' => [
                    ['id' => 'wave-band', 'name' => 'Wave Band', 'price' => '$420', 'details' => '14k rose gold, no stone', 'image' => '', 'product_url' => '', 'hotspot' => ['x' => 59, 'y' => 60], 'side' => 'right', 'size' => 'hero'],
                    ['id' => 'love-knot-studs', 'name' => 'Love Knot Studs', 'price' => '$340', 'details' => '14k rose gold, no stone', 'image' => '', 'product_url' => '', 'hotspot' => ['x' => 42.3, 'y' => 46], 'side' => 'right', 'size' => 'short'],
                    ['id' => 'diamond-drop-lariat', 'name' => 'Diamond Drop Lariat', 'price' => '$1,180', 'details' => '14k rose gold, lab-grown diamond', 'image' => '', 'product_url' => '', 'hotspot' => ['x' => 42.3, 'y' => 20], 'side' => 'right', 'size' => 'tall'],
                    ['id' => 'twist-hoops', 'name' => 'Twist Hoops', 'price' => '$360', 'details' => '14k gold, rope twist', 'image' => '', 'product_url' => '', 'hotspot' => ['x' => 28.6, 'y' => 30], 'side' => 'left', 'size' => 'tall'],
                    ['id' => 'tennis-bracelet', 'name' => 'Tennis Bracelet', 'price' => '$1,450', 'details' => '14k gold, lab-grown diamonds', 'image' => '', 'product_url' => '', 'hotspot' => ['x' => 34.6, 'y' => 40], 'side' => 'left', 'size' => 'short'],
                ],
                'ctaLabel' => 'SHOP THE FULL GIFT EDIT',
                'ctaHref' => '#gifts',
                'deliveryNote' => 'Approve your design by Dec 8 for Christmas delivery (US).',
            ],

            'product_showcase' => [
                'eyebrow' => 'Gifts, made to order',
                'heading' => 'First fine jewelry',
                'cta_label' => 'Shop under $800',
                'items' => [
                    ['name' => 'Diamond Drop Lariat', 'price' => '$680', 'detail' => '14K gold · lab-grown diamonds', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/dead6b54c7be8fa13f5bb2945f14dba835a0609a?width=592', 'badge' => 'BESTSELLER'],
                    ['name' => 'Peridot Halo Pendant', 'price' => '$390', 'detail' => '14K gold · peridot', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/9816a678bca022dfbc906683c6847565b87c6971?width=592', 'badge' => 'CUSTOMIZABLE'],
                    ['name' => 'Classic Tennis Bracelet', 'price' => '$780', 'detail' => '14K gold · 1.5 ct lab-grown', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/c1b5990b29fdb5181db6e35626ea7b4906cbdc7f?width=592', 'badge' => 'NEW'],
                    ['name' => 'Pear Bypass Ring', 'price' => '$620', 'detail' => '14K gold · lab-grown pear', 'image' => 'https://api.builder.io/api/v1/image/assets/TEMP/c1a3edcd8933350682fd55e2ed7b40cded1f5c63?width=592', 'badge' => 'CUSTOMIZABLE'],
                ],
            ],

            'press_community' => [
                'press' => [
                    'eyebrow' => 'As featured in',
                    'quote' => 'Takshila: Reinventing Jewelry With Collaboration And Personal Choice',
                    'publication' => 'Womens insider',
                    'date' => 'January 2026',
                    'cta_label' => 'Read the story',
                    'url' => 'https://womensinsider.com/takshila-reinventing-jewelry-with-collaboration-and-personal-choice/',
                    'logo_image' => 'assets/womens-insider.png',
                ],
                'community' => [
                    'eyebrow' => 'Created by our community',
                    'cta_label' => 'Browse the shop',
                    'images' => array_map(
                        fn (string $image): array => ['image_url' => $image, 'product_id' => null],
                        $communityImages
                    ),
                ],
            ],

            'technology_strip' => [
                'eyebrow' => 'The technologies we rely on',
                'subcopy' => 'The tools behind our AI Design Studio, secure payments and infrastructure.',
                'items' => [
                    ['name' => 'Anthropic', 'icon' => '/assets/Techstack/Anthropic.svg'],
                    ['name' => 'OpenAI', 'icon' => '/assets/Techstack/OpenAI.svg'],
                    ['name' => 'Gemini', 'icon' => '/assets/Techstack/Gemini.svg'],
                    ['name' => 'Stripe', 'icon' => '/assets/Techstack/Stripe.svg'],
                    ['name' => 'AWS', 'icon' => '/assets/Techstack/AWS.svg'],
                    ['name' => 'Framer', 'icon' => '/assets/Techstack/Framer.svg'],
                    ['name' => 'Figma', 'icon' => '/assets/Techstack/Figma.svg'],
                ],
            ],

            'footer' => [
                'logo_image' => 'https://api.builder.io/api/v1/image/assets/TEMP/da883c88b590ef0ce43d04cda1203058e8e351c0?width=192',
                'description' => 'Takshila is the world’s first peer-to-peer platform that lets buyers, designers, and artisans co-create original products directly with maker’s authorship and ownership verified on every piece.',
                'shipping_note' => 'Shipping to US · Global expansion coming soon',
                'groups' => [
                    ['title' => 'Platform', 'links' => [
                        ['label' => 'Design Studio', 'href' => '/design-studio'],
                        ['label' => 'Shop', 'href' => '/shop'],
                        ['label' => 'Profile', 'href' => '/profile'],
                        ['label' => 'Collections', 'href' => '/collections'],
                        ['label' => 'My Activity', 'href' => '/my-activity'],
                    ]],
                    ['title' => 'Company', 'links' => [
                        ['label' => 'Our Story', 'href' => '/our-story'],
                        ['label' => 'FAQs', 'href' => '/faqs'],
                        ['label' => 'Contact us', 'href' => '/contact'],
                        ['label' => 'Blogs', 'href' => '/blogs'],
                        ['label' => 'Careers', 'href' => '/careers'],
                    ]],
                    ['title' => 'Legal', 'links' => [
                        ['label' => 'Privacy Policy', 'href' => '/privacy-policy'],
                        ['label' => 'Terms & Conditions', 'href' => '/terms'],
                        ['label' => 'Refund Policy', 'href' => '/refund-policy'],
                        ['label' => 'Shipping Policy', 'href' => '/shipping-policy'],
                    ]],
                ],
                'newsletter_heading' => 'Takshila in your mailbox',
                'newsletter_placeholder' => 'name@example.com',
                'back_to_top_label' => 'Back to top',
                'social' => [
                    '/assets/Footericons/Instagram.svg',
                    '/assets/Footericons/Facebook.svg',
                    '/assets/Footericons/Tiktok.svg',
                    '/assets/Footericons/X.svg',
                    '/assets/Footericons/Pinterest.svg',
                    '/assets/Footericons/Linkedin.svg',
                ],
                'email' => 'hello@takshila.com',
                'copyright' => '© 2026 Takshila, Inc. All rights reserved. · Zephyrhills, FL',
                'payments' => ['VISA', 'MC', 'AMEX', 'PAYPAL', 'APPLE PAY', 'KLARNA'],
            ],
        ];
    }
}
