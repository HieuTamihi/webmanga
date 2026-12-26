<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = ['site_title', 'logo', 'about', 'privacy'];

    /** Nội dung trang giới thiệu, chưa soạn thì dùng đoạn có sẵn */
    public static function aboutText(): string
    {
        $setting = static::first();

        return $setting?->about ?: ($setting?->site_title ?: 'MangaVerse') . " là trang đọc truyện trực tuyến.\n\n"
            . 'Bạn có thể tìm truyện theo tên, tác giả hoặc thể loại, xem truyện nào đang được đọc nhiều trong ngày, '
            . 'trong tháng, trong năm, và để lại bình luận kèm nhãn dán vịt vàng dưới mỗi truyện, mỗi chương.';
    }

    /** Nội dung chính sách bảo mật, chưa soạn thì dùng bản có sẵn, viết theo đúng những gì web đang lưu */
    public static function privacyText(): string
    {
        $setting = static::first();
        if ($setting?->privacy) {
            return $setting->privacy;
        }
        $name = $setting?->site_title ?: 'MangaVerse';

        return <<<TEXT
            Trang này cho biết {$name} lưu những thông tin gì của bạn và dùng vào việc gì.

            1. Khi bạn đọc truyện
            Bạn không cần tài khoản để đọc. Web đếm lượt đọc của từng truyện theo ngày, không ghi lại ai đã đọc. Trình duyệt của bạn giữ cookie phiên làm việc và các lựa chọn về giao diện như màu nền, cỡ chữ, cùng danh sách truyện bạn theo dõi và bình luận bạn đã gửi. Các danh sách này chỉ được gửi lên để tìm thông báo cho bạn, web không lưu lại. Bạn có thể xoá chúng trong cài đặt trình duyệt.

            2. Khi bạn bình luận
            Web lưu tên bạn nhập, nội dung, nhãn dán và thời gian gửi. Những thông tin này hiện công khai dưới truyện. Địa chỉ IP chỉ được dùng tạm thời để chặn việc gửi quá nhiều bình luận liên tiếp, không lưu kèm bình luận.

            3. Khi bạn có tài khoản
            Web lưu tên, email và mật khẩu đã mã hoá để bạn đăng nhập. Email không hiện công khai.

            4. Google Drive
            Chỉ quản trị viên mới kết nối web với Google Drive, để lưu ảnh truyện vào Drive của chính họ. Web chỉ truy cập được những tệp và thư mục do web tạo ra, không xem được tệp khác. Mã truy cập do Google cấp được mã hoá khi lưu, chỉ dùng để tải ảnh truyện lên, và bị xoá khỏi web khi quản trị viên ngắt kết nối. Dữ liệu từ Google không được bán, không dùng cho quảng cáo và không chuyển cho bên khác. Người đọc không cần kết nối tài khoản Google.

            5. Dịch vụ bên ngoài
            Một số ảnh truyện được tải từ máy chủ của Google, nên Google có thể nhận được địa chỉ IP và thông tin trình duyệt của bạn. Máy chủ web cũng có thể ghi nhật ký truy cập để xử lý sự cố.

            6. Xoá thông tin
            Bạn có thể yêu cầu quản trị viên xoá bình luận hoặc tài khoản của mình.
            TEXT;
    }

    protected $hidden = ['drive_refresh_token', 'drive_script_url'];

    protected $casts = ['drive_refresh_token' => 'encrypted'];
}
