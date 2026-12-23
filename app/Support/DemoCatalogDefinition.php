<?php

namespace App\Support;

/** Illustrative destinations and schedules for local development, not a live timetable. */
class DemoCatalogDefinition
{
    public static function places(): array
    {
        return [
            'HAN'=>['Hà Nội','Nội Bài','Hà Nội'],
            'SGN'=>['Thành phố Hồ Chí Minh','Tân Sơn Nhất','Sài Gòn'],
            'DAD'=>['Đà Nẵng','Đà Nẵng','Đà Nẵng'],
            'HPH'=>['Hải Phòng','Cát Bi','Hải Phòng'],
            'QNI'=>['Quảng Ninh',null,null],
            'LCA'=>['Lào Cai',null,'Lào Cai'],
            'NBI'=>['Ninh Bình',null,'Ninh Bình'],
            'THD'=>['Thanh Hóa','Thọ Xuân','Thanh Hóa'],
            'VII'=>['Vinh','Vinh','Vinh'],
            'VDH'=>['Đồng Hới','Đồng Hới','Đồng Hới'],
            'HUI'=>['Huế','Phú Bài','Huế'],
            'UIH'=>['Quy Nhơn','Phù Cát','Diêu Trì'],
            'TBB'=>['Tuy Hòa','Tuy Hòa','Tuy Hòa'],
            'CXR'=>['Nha Trang','Cam Ranh','Nha Trang'],
            'PTH'=>['Phan Thiết',null,'Phan Thiết'],
            'DLI'=>['Đà Lạt','Liên Khương',null],
            'BMV'=>['Buôn Ma Thuột','Buôn Ma Thuột',null],
            'PXU'=>['Pleiku','Pleiku',null],
            'VCA'=>['Cần Thơ','Cần Thơ',null],
            'VTU'=>['Vũng Tàu',null,null],
            'TNI'=>['Tây Ninh',null,null],
            'LXU'=>['Long Xuyên',null,null],
            'VKG'=>['Rạch Giá',null,null],
            'CAH'=>['Cà Mau',null,null],
            'PQC'=>['Phú Quốc','Phú Quốc',null],
            'BLI'=>['Bạc Liêu',null,null],
            'STR'=>['Sóc Trăng',null,null],
            'MTH'=>['Mỹ Tho',null,null],
            'BTR'=>['Bến Tre',null,null],
            'CDO'=>['Châu Đốc',null,null],
            'LSO'=>['Lạng Sơn',null,null],
            'DIN'=>['Điện Biên Phủ',null,null],
            'YBA'=>['Yên Bái',null,'Yên Bái'],
            'PTO'=>['Phú Thọ',null,'Việt Trì'],
            'NDI'=>['Nam Định',null,'Nam Định'],
            'QNG'=>['Quảng Ngãi',null,'Quảng Ngãi'],
            'VPH'=>['Vĩnh Phúc',null,'Vĩnh Yên'],
            'HGI'=>['Hà Giang',null,null],
        ];
    }

    /** key, mode, origin, destination, illustrative km/minutes/base fare, provider, variant */
    public static function pairs(): array
    {
        $pairs=[];
        $add=function($key,$mode,$a,$b,$km,$minutes,$fare,$provider,$variant)use(&$pairs){
            $pairs[] = compact('key','mode','a','b','km','minutes','fare','provider','variant');
        };
        $air=[
            ['HAN','SGN',1720,130,1150000],['HAN','SGN',1720,135,1450000],
            ['HAN','DAD',765,85,850000],['HAN','CXR',1300,115,1080000],
            ['HAN','DLI',1420,115,1050000],['HAN','PQC',1700,135,1350000],
            ['HAN','VCA',1690,130,1200000],['HAN','UIH',1080,100,950000],
            ['SGN','HUI',630,85,820000],['SGN','HPH',1500,120,1100000],
            ['SGN','VII',880,105,890000],['SGN','VDH',750,95,920000],
            ['SGN','THD',1010,110,940000],['SGN','TBB',380,70,740000],
            ['SGN','BMV',260,60,690000],['SGN','PXU',390,75,760000],
        ];
        foreach($air as $i=>[$a,$b,$km,$minutes,$fare])$add('A'.str_pad($i+1,2,'0',STR_PAD_LEFT),'Flight',$a,$b,$km,$minutes,$fare,$i%3,'Air');
        $bus=[
            ['HAN','HPH',125,130,150000],['HAN','QNI',155,170,180000],
            ['HAN','LCA',300,300,320000],['HAN','NBI',100,120,140000],
            ['HAN','THD',165,200,190000],['HAN','VII',300,360,290000],
            ['HAN','LSO',155,190,180000],['HAN','DIN',450,600,460000],
            ['DAD','HUI',100,150,150000],['DAD','VDH',270,360,280000],
            ['DAD','UIH',320,420,330000],['DAD','TBB',430,540,390000],
            ['DAD','CXR',530,660,430000],['DAD','PXU',370,480,360000],
            ['DAD','BMV',520,660,420000],['SGN','VTU',100,150,160000],
            ['SGN','TNI',100,150,140000],['SGN','DLI',300,420,310000],
            ['SGN','VCA',170,240,210000],['SGN','MTH',70,110,120000],
            ['SGN','BTR',90,150,150000],['SGN','LXU',190,270,240000],
            ['SGN','CDO',240,330,270000],['SGN','STR',230,330,270000],
            ['SGN','BLI',280,390,300000],['SGN','VKG',250,360,280000],
            ['SGN','CAH',310,450,340000],['SGN','CXR',430,510,350000],
            ['SGN','PTH',180,240,220000],['SGN','BMV',330,420,330000],
            ['SGN','DAD',960,1140,650000],
        ];
        foreach($bus as $i=>[$a,$b,$km,$minutes,$fare])$add('B'.str_pad($i+1,2,'0',STR_PAD_LEFT),'Bus',$a,$b,$km,$minutes,$fare,$i%4,'Standard');
        foreach([2,5,17,26,27,29,30] as $n){[$a,$b,$km,$minutes,$fare]=$bus[$n];$add('S'.str_pad($n+1,2,'0',STR_PAD_LEFT),'Bus',$a,$b,$km,$minutes,$fare+90000,($n+1)%4,'Sleeper');}
        foreach([0,1,3,8,15,18,28] as $n){[$a,$b,$km,$minutes,$fare]=$bus[$n];$add('L'.str_pad($n+1,2,'0',STR_PAD_LEFT),'Bus',$a,$b,$km,$minutes,$fare+130000,($n+2)%4,'Limousine');}
        $rail=[
            ['HAN','SGN',1726,2040,980000],['HAN','DAD',790,960,690000],
            ['HAN','HUI',690,810,620000],['HAN','HPH',102,160,150000],
            ['HAN','LCA',294,480,350000],['HAN','NBI',115,150,180000],
            ['SGN','CXR',410,450,350000],['SGN','PTH',185,240,220000],
            ['SGN','UIH',650,780,540000],['SGN','TBB',530,600,460000],
            ['HAN','THD',175,210,210000],['HAN','VII',320,360,310000],
            ['HAN','VDH',520,600,470000],
        ];
        foreach($rail as $i=>[$a,$b,$km,$minutes,$fare])$add('T'.str_pad($i+1,2,'0',STR_PAD_LEFT),'Train',$a,$b,$km,$minutes,$fare,$i%2,'Rail');
        // Append only: existing keys and their schedule indexes must remain stable.
        $extra=[
            ['A17','Flight','HAN','SGN',1720,135,1390000,2,'Air',18],
            ['A18','Flight','SGN','DAD',600,80,790000,0,'Air',7],
            ['A19','Flight','SGN','DAD',600,85,1040000,1,'Air',19],
            ['A20','Flight','SGN','CXR',310,65,690000,1,'Air',9],
            ['A21','Flight','SGN','CXR',310,70,890000,2,'Air',20],
            ['A22','Flight','SGN','DLI',214,55,720000,0,'Air',14],
            ['A23','Flight','SGN','PQC',300,65,990000,1,'Air',16],
            ['A24','Flight','HAN','DAD',765,85,1090000,0,'Air',20],
            ['A25','Flight','HAN','CXR',1300,115,1290000,1,'Air',17],
            ['A26','Flight','DAD','PQC',790,100,1190000,1,'Air',11],
            ['A27','Flight','DAD','DLI',460,75,890000,2,'Air',15],
            ['B32','Bus','HAN','YBA',160,210,190000,0,'Standard',7],
            ['B33','Bus','HAN','PTO',90,120,120000,1,'Standard',10],
            ['B34','Bus','HAN','NDI',90,120,130000,2,'Standard',15],
            ['B35','Bus','DAD','QNG',130,180,170000,3,'Standard',8],
            ['B36','Bus','HAN','VPH',55,90,100000,0,'Limousine',17],
            ['B37','Bus','HAN','HGI',300,390,320000,1,'Sleeper',21],
            ['L18','Bus','SGN','DLI',300,420,490000,3,'Limousine',23],
            ['L28','Bus','SGN','CXR',430,510,550000,1,'Limousine',22],
            ['SX01','Bus','HAN','DAD',770,960,650000,2,'Sleeper',19],
            ['BX01','Bus','HAN','SGN',1700,2160,950000,3,'Sleeper',18],
            ['T14','Train','DAD','HUI',100,160,170000,0,'Rail',7],
            ['T15','Train','DAD','CXR',530,600,430000,1,'Rail',20],
            ['T16','Train','HAN','NDI',87,120,130000,0,'Rail',6],
            ['T17','Train','HAN','PTO',80,130,140000,1,'Rail',10],
            ['T18','Train','HAN','YBA',155,240,210000,0,'Rail',18],
            ['T19','Train','HAN','VPH',55,95,100000,1,'Rail',16],
            ['T20','Train','DAD','QNG',130,200,190000,0,'Rail',13],
        ];
        foreach($extra as [$key,$mode,$a,$b,$km,$minutes,$fare,$provider,$variant,$hour]){
            $add($key,$mode,$a,$b,$km,$minutes,$fare,$provider,$variant);
            $last=array_key_last($pairs);$pairs[$last]['hour']=$hour;$pairs[$last]['returnHour']=($hour+3)%24;
        }
        return $pairs;
    }

    public static function providers(): array
    {
        return [
            'Flight'=>['Bắc Việt Air (mẫu)','Biển Xanh Air (mẫu)','Cánh Việt Air (mẫu)'],
            'Bus'=>['Xe khách Hành Trình Việt (mẫu)','Xe khách Bình Minh (mẫu)','Xe khách Miền Xanh (mẫu)','Xe khách Bắc Nam (mẫu)'],
            'Train'=>['Đường sắt Bắc Nam (mẫu)','Đường sắt Di Sản (mẫu)'],
        ];
    }
}
