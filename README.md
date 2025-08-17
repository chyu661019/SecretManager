# 密鑰管理器 (Secret Manager)

一個安全的密鑰管理系統，用於儲存和管理 API Keys、密碼和其他敏感資訊。

## 功能特色

### 🔐 安全功能
- **AES-256-CBC 加密**: 敏感資料使用軍用級加密
- **密碼保護**: 個別密鑰項目可選擇加密保護
- **遮罩顯示**: 加密值只顯示最後幾個字元，中間用星號遮蔽
- **安全複製**: 一鍵複製實際值到剪貼簿

### 📱 使用者介面
- **響應式設計**: 支援桌面和行動裝置
- **漢堡選單**: 現代化的導航介面
- **中文化界面**: 完整繁體中文支援
- **即時回饋**: 操作提示和狀態通知

### 🛠 管理功能
- **完整 CRUD**: 建立、讀取、更新、刪除密鑰
- **進階搜尋**: 依名稱或描述篩選
- **彈性排序**: 多種排序選項
- **分頁顯示**: 有效處理大量資料
- **操作日誌**: 完整的操作歷史記錄

## 快速開始

### 前置需求
- Docker
- Docker Compose

### 安裝步驟

1. **複製專案**
   ```bash
   git clone https://github.com/your-username/SecretManager.git
   cd SecretManager
   ```

2. **設定環境變數**
   ```bash
   cp .env.example .env
   ```
   
   編輯 `.env` 檔案，設定您的資料庫密碼和加密金鑰：
   ```env
   DB_PASSWORD=your_secure_password_here
   ENCRYPTION_KEY=your_32_character_encryption_key_here
   MYSQL_ROOT_PASSWORD=your_mysql_root_password_here
   MYSQL_PASSWORD=your_secure_password_here
   ```

3. **啟動服務**
   ```bash
   docker-compose up -d
   ```

4. **訪問應用程式**
   - 主應用程式: http://localhost:8083
   - phpMyAdmin: http://localhost:8082

## 系統架構

```
SecretManager/
├── src/                    # 應用程式原始碼
│   ├── api/               # REST API 端點
│   ├── config/            # 設定檔案
│   ├── css/               # 樣式表
│   ├── js/                # JavaScript 檔案
│   ├── models/            # 資料模型
│   └── index.html         # 主頁面
├── database/              # 資料庫初始化腳本
├── config/                # 伺服器設定
├── docker-compose.yml     # Docker 服務定義
├── Dockerfile            # 應用程式容器定義
└── .env.example          # 環境變數範本
```

## API 文件

### 密鑰管理 API

#### 取得所有密鑰
```http
GET /api/secrets.php?page=1&limit=10&search=keyword&sort=updated_desc
```

#### 取得單一密鑰
```http
GET /api/secrets.php?id=1
```

#### 建立密鑰
```http
POST /api/secrets.php
Content-Type: application/json

{
  "name": "GitHub API",
  "description": "GitHub 存取權杖",
  "items": [
    {
      "key": "token",
      "value": "ghp_xxxxxxxxxxxx",
      "is_password_protected": true
    }
  ]
}
```

#### 更新密鑰
```http
PUT /api/secrets.php?id=1
Content-Type: application/json

{
  "name": "GitHub API",
  "description": "更新的描述",
  "items": [...]
}
```

#### 重新命名密鑰
```http
PUT /api/secrets.php?id=1
Content-Type: application/json

{
  "action": "rename",
  "name": "新名稱"
}
```

#### 刪除密鑰
```http
DELETE /api/secrets.php?id=1
```

### 操作日誌 API

#### 取得操作記錄
```http
GET /api/logs.php?page=1&limit=20&date_from=2024-01-01&date_to=2024-12-31&action=create
```

## 資料庫結構

### secrets 表
- `id`: 主鍵
- `secret_name`: 密鑰名稱
- `secret_description`: 描述
- `created_at`: 建立時間
- `updated_at`: 更新時間

### secret_items 表
- `id`: 主鍵
- `secret_id`: 外鍵關聯到 secrets
- `item_key`: 項目鍵名
- `item_value`: 項目值（可能加密）
- `is_password_protected`: 是否密碼保護
- `created_at`: 建立時間
- `updated_at`: 更新時間

### logs 表
- `id`: 主鍵
- `action`: 操作類型
- `target_type`: 目標類型
- `target_id`: 目標 ID
- `target_name`: 目標名稱
- `details`: 操作詳情
- `created_at`: 操作時間

## 安全考量

1. **環境變數**: 敏感資訊存放在 `.env` 檔案中，不會被提交到版本控制
2. **資料加密**: 使用 AES-256-CBC 加密演算法
3. **SQL 注入防護**: 使用 PDO 預處理語句
4. **輸入驗證**: 前後端雙重驗證
5. **錯誤處理**: 適當的錯誤訊息，不洩露敏感資訊

## 開發指南

### 本地開發環境

1. **修改程式碼**: 直接編輯 `src/` 目錄下的檔案
2. **重新啟動**: 修改 PHP 檔案後需要重新啟動容器
   ```bash
   docker-compose restart web
   ```
3. **查看日誌**: 
   ```bash
   docker-compose logs -f web
   ```

### 資料庫管理

- **phpMyAdmin**: http://localhost:8082
- **直接連線**: 
  ```bash
  docker-compose exec db mysql -u secret_user -p secret_manager
  ```

## 故障排除

### 常見問題

1. **容器無法啟動**
   - 檢查 `.env` 檔案是否正確設定
   - 確認 Docker 和 Docker Compose 已安裝

2. **資料庫連線失敗**
   - 檢查資料庫密碼設定
   - 等待資料庫完全啟動（約 30 秒）

3. **加密錯誤**
   - 確認 `ENCRYPTION_KEY` 為 32 字元長度
   - 檢查金鑰是否包含特殊字元

### 日誌查看

```bash
# 查看所有服務日誌
docker-compose logs

# 查看特定服務日誌
docker-compose logs web
docker-compose logs db

# 即時查看日誌
docker-compose logs -f
```

## 貢獻指南

1. Fork 此專案
2. 建立功能分支 (`git checkout -b feature/AmazingFeature`)
3. 提交變更 (`git commit -m 'Add some AmazingFeature'`)
4. 推送到分支 (`git push origin feature/AmazingFeature`)
5. 開啟 Pull Request

## 授權條款

此專案採用 MIT 授權條款 - 詳見 [LICENSE](LICENSE) 檔案

## 更新日誌

### v1.0.0 (2024-08-17)
- 初始版本發布
- 完整的密鑰管理功能
- 中文化界面
- Docker 容器化部署
- 安全加密功能
- 操作日誌系統

## 聯絡資訊

如有問題或建議，請開啟 [Issue](https://github.com/your-username/SecretManager/issues)

---

**⚠️ 重要提醒**: 請務必修改預設密碼和加密金鑰，並定期備份您的資料！
