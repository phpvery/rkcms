-- 短剧站扩展配置（上传 / Redis / 验证码）
-- 提示：直接执行本文件改的是数据库；后台若用 Redis 缓存，请再到后台「系统配置」保存一次，或删除 Redis 里 ba:captcha_* / ba:upload_* / ba:redis_* 键让配置生效。
-- 在新环境执行一次：mysql -uroot -p 库名 < docs/admin-config.sql
-- 按 name 唯一键覆盖，可重复执行

SET NAMES utf8mb4;

INSERT INTO ba_config (name,`group`,title,tip,type,value,content,rule,extend,allow_del,weigh) VALUES ('captcha_register','captcha','会员注册验证码','会员注册时需要输入验证码，关闭后注册不需要','switch','1',NULL,'','','0','3')
ON DUPLICATE KEY UPDATE `group`=VALUES(`group`),title=VALUES(title),tip=VALUES(tip),type=VALUES(type),value=VALUES(value),content=VALUES(content),rule=VALUES(rule),extend=VALUES(extend),allow_del=VALUES(allow_del),weigh=VALUES(weigh);

INSERT INTO ba_config (name,`group`,title,tip,type,value,content,rule,extend,allow_del,weigh) VALUES ('captcha_front_login','captcha','前台登录验证码','前台会员登录时需要输入验证码，关闭后登录不需要','switch','1',NULL,'','','0','2')
ON DUPLICATE KEY UPDATE `group`=VALUES(`group`),title=VALUES(title),tip=VALUES(tip),type=VALUES(type),value=VALUES(value),content=VALUES(content),rule=VALUES(rule),extend=VALUES(extend),allow_del=VALUES(allow_del),weigh=VALUES(weigh);

INSERT INTO ba_config (name,`group`,title,tip,type,value,content,rule,extend,allow_del,weigh) VALUES ('captcha_admin_login','captcha','后台登录验证码','后台管理员登录时需要点击验证码，关闭后不需要','switch','1',NULL,'','','0','1')
ON DUPLICATE KEY UPDATE `group`=VALUES(`group`),title=VALUES(title),tip=VALUES(tip),type=VALUES(type),value=VALUES(value),content=VALUES(content),rule=VALUES(rule),extend=VALUES(extend),allow_del=VALUES(allow_del),weigh=VALUES(weigh);

INSERT INTO ba_config (name,`group`,title,tip,type,value,content,rule,extend,allow_del,weigh) VALUES ('redis_enabled','redis','启用 Redis 缓存','关闭后自动回退文件缓存，保存后立即生效','switch','1',NULL,'','','0','100')
ON DUPLICATE KEY UPDATE `group`=VALUES(`group`),title=VALUES(title),tip=VALUES(tip),type=VALUES(type),value=VALUES(value),content=VALUES(content),rule=VALUES(rule),extend=VALUES(extend),allow_del=VALUES(allow_del),weigh=VALUES(weigh);

INSERT INTO ba_config (name,`group`,title,tip,type,value,content,rule,extend,allow_del,weigh) VALUES ('redis_host','redis','Redis 地址','例如 127.0.0.1','string','127.0.0.1',NULL,'','','0','90')
ON DUPLICATE KEY UPDATE `group`=VALUES(`group`),title=VALUES(title),tip=VALUES(tip),type=VALUES(type),value=VALUES(value),content=VALUES(content),rule=VALUES(rule),extend=VALUES(extend),allow_del=VALUES(allow_del),weigh=VALUES(weigh);

INSERT INTO ba_config (name,`group`,title,tip,type,value,content,rule,extend,allow_del,weigh) VALUES ('redis_port','redis','端口','默认 6379','number','6379',NULL,'','','0','80')
ON DUPLICATE KEY UPDATE `group`=VALUES(`group`),title=VALUES(title),tip=VALUES(tip),type=VALUES(type),value=VALUES(value),content=VALUES(content),rule=VALUES(rule),extend=VALUES(extend),allow_del=VALUES(allow_del),weigh=VALUES(weigh);

INSERT INTO ba_config (name,`group`,title,tip,type,value,content,rule,extend,allow_del,weigh) VALUES ('redis_password','redis','密码','留空表示无密码','password','',NULL,'','','0','70')
ON DUPLICATE KEY UPDATE `group`=VALUES(`group`),title=VALUES(title),tip=VALUES(tip),type=VALUES(type),value=VALUES(value),content=VALUES(content),rule=VALUES(rule),extend=VALUES(extend),allow_del=VALUES(allow_del),weigh=VALUES(weigh);

INSERT INTO ba_config (name,`group`,title,tip,type,value,content,rule,extend,allow_del,weigh) VALUES ('redis_select','redis','数据库编号','默认 0，多个站点可错开','number','0',NULL,'','','0','60')
ON DUPLICATE KEY UPDATE `group`=VALUES(`group`),title=VALUES(title),tip=VALUES(tip),type=VALUES(type),value=VALUES(value),content=VALUES(content),rule=VALUES(rule),extend=VALUES(extend),allow_del=VALUES(allow_del),weigh=VALUES(weigh);

INSERT INTO ba_config (name,`group`,title,tip,type,value,content,rule,extend,allow_del,weigh) VALUES ('upload_ftp_enabled','upload','开启 FTP 远程上传','开启：封面等图片上传到 FTP；关闭：存本地 public/uploads','switch','0',NULL,'','','0','99')
ON DUPLICATE KEY UPDATE `group`=VALUES(`group`),title=VALUES(title),tip=VALUES(tip),type=VALUES(type),value=VALUES(value),content=VALUES(content),rule=VALUES(rule),extend=VALUES(extend),allow_del=VALUES(allow_del),weigh=VALUES(weigh);

INSERT INTO ba_config (name,`group`,title,tip,type,value,content,rule,extend,allow_del,weigh) VALUES ('upload_ftp_host','upload','FTP 地址','例如 ftp.example.com 或 1.2.3.4','string','',NULL,'','','0','98')
ON DUPLICATE KEY UPDATE `group`=VALUES(`group`),title=VALUES(title),tip=VALUES(tip),type=VALUES(type),value=VALUES(value),content=VALUES(content),rule=VALUES(rule),extend=VALUES(extend),allow_del=VALUES(allow_del),weigh=VALUES(weigh);

INSERT INTO ba_config (name,`group`,title,tip,type,value,content,rule,extend,allow_del,weigh) VALUES ('upload_ftp_port','upload','FTP 端口','默认 21','number','21',NULL,'','','0','97')
ON DUPLICATE KEY UPDATE `group`=VALUES(`group`),title=VALUES(title),tip=VALUES(tip),type=VALUES(type),value=VALUES(value),content=VALUES(content),rule=VALUES(rule),extend=VALUES(extend),allow_del=VALUES(allow_del),weigh=VALUES(weigh);

INSERT INTO ba_config (name,`group`,title,tip,type,value,content,rule,extend,allow_del,weigh) VALUES ('upload_ftp_user','upload','FTP 用户名','','string','',NULL,'','','0','96')
ON DUPLICATE KEY UPDATE `group`=VALUES(`group`),title=VALUES(title),tip=VALUES(tip),type=VALUES(type),value=VALUES(value),content=VALUES(content),rule=VALUES(rule),extend=VALUES(extend),allow_del=VALUES(allow_del),weigh=VALUES(weigh);

INSERT INTO ba_config (name,`group`,title,tip,type,value,content,rule,extend,allow_del,weigh) VALUES ('upload_ftp_pass','upload','FTP 密码','','password','',NULL,'','','0','95')
ON DUPLICATE KEY UPDATE `group`=VALUES(`group`),title=VALUES(title),tip=VALUES(tip),type=VALUES(type),value=VALUES(value),content=VALUES(content),rule=VALUES(rule),extend=VALUES(extend),allow_del=VALUES(allow_del),weigh=VALUES(weigh);

INSERT INTO ba_config (name,`group`,title,tip,type,value,content,rule,extend,allow_del,weigh) VALUES ('upload_ftp_root','upload','图片根目录','FTP 登录后的图片根目录，程序自动按 YYYY/MM 建子目录','string','/uploads',NULL,'','','0','94')
ON DUPLICATE KEY UPDATE `group`=VALUES(`group`),title=VALUES(title),tip=VALUES(tip),type=VALUES(type),value=VALUES(value),content=VALUES(content),rule=VALUES(rule),extend=VALUES(extend),allow_del=VALUES(allow_del),weigh=VALUES(weigh);

INSERT INTO ba_config (name,`group`,title,tip,type,value,content,rule,extend,allow_del,weigh) VALUES ('upload_ftp_url','upload','访问前缀','根目录对应的 Web 访问前缀，如 https://img.example.com/uploads（不带末尾斜杠）','string','',NULL,'','','0','93')
ON DUPLICATE KEY UPDATE `group`=VALUES(`group`),title=VALUES(title),tip=VALUES(tip),type=VALUES(type),value=VALUES(value),content=VALUES(content),rule=VALUES(rule),extend=VALUES(extend),allow_del=VALUES(allow_del),weigh=VALUES(weigh);

UPDATE ba_config SET value='[{"key":"basics","value":"Basics"},{"key":"mail","value":"Mail"},{"key":"upload","value":"上传配置"},{"key":"config_quick_entrance","value":"Config Quick entrance"},{"key":"ai","value":"AI"},{"key":"redis","value":"缓存与 Redis"},{"key":"captcha","value":"验证码"}]' WHERE name='config_group';
