# DLK引流工具站

面向海外华人市场的全平台短视频AI引流获客系统，内置蜘蛛池SEO推广系统。

## 功能特性

### 主站（虚拟发卡电商）
- 9个引流工具产品（抖音/小红书/快手/B站）
- 易支付收款（支付宝/微信），自动发卡秒到账
- 产品独立SEO优化，FAQ结构化数据
- 新闻资讯系统，43篇引流教程文章
- 后台管理：商品/卡密/订单/文章/SEO关键词/蜘蛛统计

### 蜘蛛池SEO系统
- 50个泛域名子站，覆盖抖音/小红书/快手/B站/AI/截流/获客等垂直领域
- 1900+核心关键词，每关键词独立页面
- 120段文章模板，自动生成差异化内容
- Bing IndexNow自动推送（每天凌晨3点）
- 双域名部署（dlkseo.com + yinliutools.com）
- 缓存机制，秒级响应

### 技术栈
- PHP 7.3 + MySQL
- Nginx伪静态（pretty URL）
- Cloudflare CDN + SSL
- 面向Google/Bing中文SEO优化

## 演示地址
- 主站：https://www.adlkwl.com
- 蜘蛛池：https://douyin.dlkseo.com

## 后台
- 地址：https://www.adlkwl.com/admin/
- 蜘蛛池已整合到主站后台，共用管理员账号

## 部署
1. 环境要求：PHP 7.3+，MySQL 5.7+，Nginx
2. 导入数据库，修改 includes/config.php 数据库配置
3. 配置Nginx伪静态（参考 nginx.conf.example）
4. 蜘蛛池需配置泛域名解析 *.yourdomain.com
5. 设置定时任务：每天3点执行 cron_push.php

## 面向市场
海外华人（北美/东南亚/欧洲），通过Google/Bing中文搜索获客。
