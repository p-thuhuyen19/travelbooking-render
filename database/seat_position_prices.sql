-- Apply once to the current 20-row fleet. Existing order lines keep their booked prices.
START TRANSACTION;
UPDATE GHETHEOCHUYEN s
JOIN CHUYEN c ON c.MaChuyen=s.MaChuyen
JOIN TUYEN t ON t.MaTuyen=c.MaTuyen
JOIN GHE g ON g.MaGhe=s.MaGhe AND g.MaPhuongTien=c.MaPhuongTien
SET s.PhuThu=CASE
    WHEN g.SoHang IN (5,6) THEN 90000
    WHEN g.SoHang BETWEEN 7 AND 9 THEN 50000
    WHEN g.SoHang IN (10,11) THEN 70000
END
WHERE DATABASE()='web_dulich_compact' AND t.LoaiPhuongTien='Flight'
 AND c.TrangThai='Scheduled' AND c.ThoiGianKhoiHanh>UTC_TIMESTAMP()
 AND g.LoaiGhe='Economy' AND g.SoHang BETWEEN 5 AND 11 AND s.PhuThu=0;
SELECT ROW_COUNT() AS updated_seats;
COMMIT;
