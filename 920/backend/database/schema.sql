-- 电话号码查询系统数据库架构
-- SQLite 3

-- 电话记录表
CREATE TABLE IF NOT EXISTS phones (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT,
    phone TEXT,
    company TEXT,
    address TEXT,
    note TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

-- 创建索引以提升查询性能
CREATE INDEX IF NOT EXISTS idx_phone ON phones(phone);
CREATE INDEX IF NOT EXISTS idx_name ON phones(name);

-- 排除记录表
CREATE TABLE IF NOT EXISTS excluded_phones (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    phone_id INTEGER NOT NULL,
    excluded_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    excluded_by TEXT,
    FOREIGN KEY (phone_id) REFERENCES phones(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_excluded_phone_id ON excluded_phones(phone_id);

-- 搜索关键词统计表
CREATE TABLE IF NOT EXISTS search_keywords (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    keyword TEXT UNIQUE NOT NULL,
    search_count INTEGER DEFAULT 1,
    last_searched_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_keyword ON search_keywords(keyword);
CREATE INDEX IF NOT EXISTS idx_search_count ON search_keywords(search_count DESC);

-- 活动日志表
CREATE TABLE IF NOT EXISTS activity_logs (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    action TEXT NOT NULL,
    details TEXT,
    ip_address TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_log_created_at ON activity_logs(created_at DESC);

-- 管理员用户表
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT UNIQUE NOT NULL,
    password_hash TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
