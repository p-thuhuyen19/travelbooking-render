-- Bảng liên kết tài khoản Google/Facebook/Apple với TAIKHOAN.
-- Không thay đổi cấu trúc bảng TAIKHOAN hiện có.

CREATE TABLE IF NOT EXISTS TAIKHOANMANGXAHOI (
    -- Mã riêng của mỗi liên kết.
    MaLienKet INT NOT NULL AUTO_INCREMENT,

    -- Tài khoản của website mà liên kết này thuộc về.
    -- Dùng INT có dấu để khớp với TAIKHOAN.MaTaiKhoan.
    MaTaiKhoan INT NOT NULL,

    -- Nhà cung cấp đăng nhập được hỗ trợ.
    Provider ENUM('google', 'facebook', 'apple')
        CHARACTER SET ascii COLLATE ascii_bin NOT NULL,

    -- ID người dùng do nhà cung cấp trả về, không phải email.
    -- So sánh chính xác, có phân biệt chữ hoa/thường.
    ProviderUserId VARCHAR(191)
        CHARACTER SET ascii COLLATE ascii_bin NOT NULL,

    -- Thời điểm tạo liên kết.
    NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (MaLienKet),

    -- Một danh tính mạng xã hội chỉ liên kết với một tài khoản website.
    UNIQUE KEY uq_social_identity (Provider, ProviderUserId),

    -- Mỗi tài khoản website liên kết tối đa một danh tính mỗi nhà cung cấp.
    UNIQUE KEY uq_account_provider (MaTaiKhoan, Provider),

    -- Không cho tạo liên kết tới tài khoản website không tồn tại.
    -- Khi tài khoản website bị xóa, xóa luôn các liên kết của tài khoản đó.
    CONSTRAINT fk_social_account
        FOREIGN KEY (MaTaiKhoan)
        REFERENCES TAIKHOAN (MaTaiKhoan)
        ON DELETE CASCADE
) ENGINE=InnoDB
  DEFAULT CHARSET=utf8mb4
  COLLATE=utf8mb4_unicode_ci;