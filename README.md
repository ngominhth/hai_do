# NVMTech Marine MVP
Không dùng để điều hướng, tránh va chạm hoặc xác định độ sâu an toàn. Chưa kiểm thử thực địa.
## Cài đặt Coolify
1. Trên Server 2 (192.168.1.30), giải nén ZIP, cd vào thư mục dự án, chạy `sudo bash install.sh`. Đọc .env bằng sudo và lưu bí mật an toàn. Không đưa .env lên GitHub.
2. Đưa mã nguồn lên repository riêng. Trong Coolify tạo resource Docker Compose từ repo, chọn compose.yaml. Khai báo DB_PASSWORD và DB_ROOT_PASSWORD từ .env. Không public cổng MySQL. Chọn service web, domain http://marine.mediawinwin.info, port 80. Deploy. Kiểm tra logs và trạng thái DB; lần đầu MySQL cần thời gian khởi tạo.
3. DNS A marine.mediawinwin.info trỏ IP public của Server 1. Trên aaPanel Server 1 tạo website domain này, cấp SSL, cấu hình reverse proxy đến http://192.168.1.30:80/ với ProxyPreserveHost On. Ví dụ trong vhost HTTPS:
```
ProxyPreserveHost On
ProxyPass / http://192.168.1.30:80/
ProxyPassReverse / http://192.168.1.30:80/
RequestHeader set X-Forwarded-Proto "https"
```
Không thêm trùng ProxyPass nếu aaPanel đã tạo. Kiểm tra apachectl -t trước khi reload Apache bằng cơ chế của aaPanel. Giữ SSL tại Server 1; không mở MySQL ra Internet.
4. Kiểm tra từ Server 1: `curl -I -H 'Host: marine.mediawinwin.info' http://192.168.1.30/`. Sau đó mở HTTPS trên điện thoại. GPS và cookie yêu cầu HTTPS.
5. Android Chrome: menu > Cài đặt ứng dụng (nếu hỗ trợ). iOS Safari: Chia sẻ > Thêm vào màn hình chính. Đây là PWA, không phải Flutter/APK/IPA. GPS nền không được bảo đảm.
## Dữ liệu
- OpenStreetMap và OpenSeaMap: bản đồ tham khảo online; tuân thủ điều khoản tile, không tải hàng loạt.
- DEPTH_URL: URL tile XYZ được cấp phép, ví dụ dạng https://your-provider/{z}/{x}/{y}.png. Chưa kèm dữ liệu GEBCO hoặc ENC.
- AIS_URL: HTTPS endpoint JSON có CORS, trả mảng {mmsi,lat,lon,timestamp} (ISO 8601 UTC). Không kèm feed; không đặt API key trong URL công khai. Nút AIS làm mới thủ công.
- Offline: đặt tile PNG XYZ được cấp phép trong /data/nvmtech-marine/charts/z/x/y.png. Mở chế độ offline khi online và duyệt các tile cần dùng để cache. Chưa có tải vùng hàng loạt, quản lý dung lượng hay bảo đảm cache tồn tại. GPS và track cục bộ có thể hoạt động offline; tài khoản và điểm cá cần mạng. Không dựa vào cache cho chuyến đi biển.
- Open-Meteo: dự báo sóng/gió theo điểm chọn; kiểm tra điều khoản thương mại và giới hạn API.
## Kiểm thử trước khi mở public
Kiểm tra đăng ký, đăng nhập, cách ly điểm cá giữa hai tài khoản, GPS HTTPS, mất mạng, dữ liệu AIS cũ, nguồn độ sâu. Bổ sung rate limit đăng nhập/đăng ký ở gateway, xác minh email, sao lưu MySQL, chính sách riêng tư, quota và kiểm thử bảo mật. Track lưu trên thiết bị dùng chung, không tách theo tài khoản; xóa dữ liệu trình duyệt để xóa track. Không mở public trước khi hoàn thành các bước này. Không có tự động định tuyến, cảnh báo va chạm, ENC chính thức hoặc ứng dụng native trong MVP.

## Nâng cấp 2.0
Giữ nguyên compose.yaml, DB_PASSWORD, DB_ROOT_PASSWORD và các bind mount. Sao lưu MySQL trước khi cập nhật. Chép đè public/ vào repo hiện tại, commit và push, Redeploy trên Coolify. Không chạy down -v hoặc xóa /data/nvmtech-marine/mysql. Domain hiện tại haido.mediawinwin.info giữ nguyên. Nếu giao diện cũ còn xuất hiện, tải lại trang sau khi service worker mới kích hoạt.

2.0 bổ sung giao diện toàn màn hình, HUD GPS, hướng GPS (không phải la bàn từ), chế độ đêm, tuyến thủ công và đo hải lý. AIS và độ sâu vẫn cần AIS_URL và DEPTH_URL hợp lệ; offline chỉ cache tile cục bộ đã truy cập. Không dùng để điều hướng hoặc tránh va chạm. Không có Flutter native, dữ liệu ENC hay GEBCO đi kèm.

## V3 – cập nhật haido.mediawinwin.info
Giữ nguyên compose, biến môi trường, thư mục mysql. Sao lưu database trước. Sao chép toàn bộ mã nguồn V3 (không ghi đè .env), git add ., commit, push, Redeploy Coolify.

### GEBCO
Tải GeoTIFF elevation từ https://www.gebco.net/ (chọn vùng 102–118 E, 6–24 N hoặc raster toàn cầu). Giải nén nếu là ZIP. Chép GeoTIFF và thư mục scripts lên chính máy Ubuntu chạy container. Chạy `sudo bash scripts/build-depth.sh /duong/dan/gebco.tif 'GEBCO phiên bản đã tải'`. Hoặc dùng `sudo bash scripts/download-depth.sh 'URL HTTPS trực tiếp tới GeoTIFF' 'GEBCO phiên bản đã tải'`. Không dùng URL trang HTML hay ZIP. Cần dung lượng đĩa và Internet để cài GDAL. Script tạo tile XYZ zoom 5–10, lưới truy vấn và metadata. Bấm Độ sâu, chạm bản đồ để xem giá trị ước tính. Zoom cao chỉ phóng đại dữ liệu gốc. Không phải ENC, không dùng điều hướng. Không tải hàng loạt OSM/Esri. Offline chỉ cache tile nội bộ đã xem; chưa có tải theo vùng. AIS vẫn cần API cấu hình. PWA không phải Flutter native. Chưa chạy thử GDAL trên dữ liệu thật.

## V4.0
Giữ nguyên compose và dữ liệu GEBCO/MySQL hiện có. Copy mã nguồn vào repo, git push và redeploy. Không cần build lại GEBCO. Số độ sâu là mẫu lưới GEBCO, không phải số đo hải đồ chính thức. Nút 3D vẽ mô hình lưới tĩnh vùng đang xem, không phải mô hình điều hướng. Offline lưu tối đa 400 tile GEBCO ở một mức zoom; không lưu nền OSM hay API. Thanh màu điều chỉnh độ trong suốt. Đo NM theo các đoạn thẳng, không kiểm tra an toàn. AIS vẫn cần nguồn riêng. Chưa có nhãn số trên đường đồng mức. Kiểm tra trình duyệt thực tế sau deploy.

## V5 ENC preview
Keep existing MySQL and GEBCO volumes. Create `/data/nvmtech-marine/enc/processed` on host before deployment. Only publish cells whose license explicitly allows public web redistribution. For private licenses do not import into this public endpoint. No S-63 decryption, S-101 or certified S-52 rendering. No official data bundled. Obtain free official cells (e.g. NOAA US) or licensed Vietnamese cells from authorized suppliers; copy unencrypted .000 and consecutive updates beside it to host, then `sudo bash scripts/import-enc.sh /path/cell.000 'Publisher / edition / update'`. Import one cell at a time; select it in ENC panel. Updates applied by GDAL when present; verify edition/update externally. WMS: set ENC_WMS_URL, ENC_WMS_LAYERS, ENC_WMS_ATTRIBUTION in Coolify, redeploy. Only public HTTPS WMS authorized for browser use; no secrets in URL. No offline ENC support. Display is simplified and not suitable for navigation. Large cells may be slow. Existing GEBCO labels remain separate.

## 5.1 Boating Edition
Thanh công cụ thu gọn, kế hoạch tuyến thủ công (NM, thời gian, nhiên liệu, phương vị), lưu tuyến và điểm trên thiết bị, nhập GPX tối đa 5 MB, xuất tuyến GPX. Dữ liệu mới lưu localStorage, không đồng bộ tài khoản. GPX nhiều tuyến/đoạn được gộp; không dùng để điều hướng. Không có tự động tìm luồng an toàn, sonar, thủy triều hoặc đồng bộ plotter. Giữ nguyên volume và cấu hình ENC/GEBCO. Kiểm thử trình duyệt sau deploy.

## V6.0 Navigation (thử nghiệm)
Giữ nguyên compose và dữ liệu. Nút Đi biển: tạo tuyến thủ công >=2 điểm, bật GPS, bắt đầu, xác nhận chuyển điểm, kết thúc. GPS phải mới trong 15 giây và sai số <=100 m. ETA theo tốc độ hiện tại, lệch tuyến tính khoảng cách tới đoạn đang chọn. Neo và MOB chỉ là hỗ trợ cục bộ; không gửi SOS. Âm thanh và giữ màn hình phụ thuộc trình duyệt; không chạy nền đáng tin cậy. Chỉ hướng Bắc, không xoay bản đồ. Chuyến tối đa 20.000 điểm, lưu bản cuối trên thiết bị; nút lưu tài khoản tạo bảng nav_trips nếu quyền DB cho phép, không tự gửi vị trí. Danh sách máy chủ chỉ xem tóm tắt. Offline giữ cơ chế GEBCO V4, không có ENC offline hay kiểm tra tuyến an toàn. Không dùng làm phương tiện điều hướng duy nhất. Kiểm thử trên bờ trước, không dùng thử nghiệm để quyết định an toàn trên biển.
