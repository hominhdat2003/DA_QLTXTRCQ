<?php

namespace Database\Seeders;

use App\Models\Supplier;
use Illuminate\Database\Seeder;

class PublicSupplierSeeder extends Seeder
{
    public function run(): void
    {
        $suppliers = [
            [
                'name' => 'Công ty TNHH Đà Lạt GAP',
                'phone' => null,
                'email' => null,
                'address' => 'Đà Lạt, Lâm Đồng',
                'record_type' => Supplier::TYPE_PUBLIC_REFERENCE,
                'notes' => 'Thông tin do đơn vị công bố: thành lập năm 2008, duy trì hệ thống quản lý chất lượng Global G.A.P và sản xuất, cung cấp rau quả. Đây không phải xác minh độc lập hoặc bằng chứng cung ứng cho cửa hàng. Nguồn: https://www.dalatgap.com/gioi-thieu/ ; website: https://www.dalatgap.com/',
            ],
            [
                'name' => 'Vina T&T Group',
                'phone' => null,
                'email' => 'info@vinatt.com',
                'address' => '79 Trần Huy Liệu, Phường 11, Quận Phú Nhuận, TP. Hồ Chí Minh',
                'record_type' => Supplier::TYPE_PUBLIC_REFERENCE,
                'notes' => 'Website đơn vị giới thiệu trái cây tươi, trái cây đông lạnh, gạo và nước mắm. Thông tin liên hệ lấy từ website; không xác nhận quan hệ cung ứng cho cửa hàng. Nguồn sản phẩm: https://vinatt.com/san-pham ; liên hệ: https://vinatt.com/lien-he',
            ],
            [
                'name' => 'The Fruit Republic',
                'phone' => null,
                'email' => null,
                'address' => '86 Cao Triều Phát, khu Hưng Gia 4, phường Tân Hưng, TP. Hồ Chí Minh',
                'record_type' => Supplier::TYPE_PUBLIC_REFERENCE,
                'notes' => 'Website có danh mục trái cây và thông tin liên hệ công khai. Thông tin tham khảo, không xác nhận quan hệ cung ứng cho cửa hàng. Nguồn danh mục: https://thefruitrepublic.com/products/fruits ; liên hệ: https://thefruitrepublic.com/contact',
            ],
            [
                'name' => 'Nafoods Group',
                'phone' => '+84 28 37 447 666',
                'email' => null,
                'address' => '47 Nguyễn Cảnh Hoan, phường Vinh Hưng, tỉnh Nghệ An',
                'record_type' => Supplier::TYPE_PUBLIC_REFERENCE,
                'notes' => 'Website giới thiệu chuỗi nông nghiệp và chế biến; tin doanh nghiệp nêu vùng nguyên liệu dứa tại Nghệ An. Điện thoại và địa chỉ lấy từ trang liên hệ. Không xác nhận quan hệ cung ứng cho cửa hàng. Nguồn: https://www.nafoods.com/ ; tin về dứa: https://www.nafoods.com/nafoods-harvests-the-first-pineapple-crop-in-tri-le-marking-a-positive-milestone-for-export-oriented-raw-material-development/ ; liên hệ: https://www.nafoods.com/contact/',
            ],
            [
                'name' => 'Organica',
                'phone' => '0901 82 86 89',
                'email' => null,
                'address' => null,
                'record_type' => Supplier::TYPE_PUBLIC_REFERENCE,
                'notes' => 'Website công bố có hệ thống trang trại và phân phối rau củ ôn đới, nhiệt đới cùng thực phẩm hữu cơ. Số điện thoại lấy từ trang liên hệ; không xác nhận khả năng cung ứng sỉ hoặc quan hệ với cửa hàng. Nguồn: https://organica.vn/pages/lien-he',
            ],
        ];

        foreach ($suppliers as $supplier) {
            Supplier::updateOrCreate(
                ['name' => $supplier['name']],
                $supplier,
            );
        }
    }
}
