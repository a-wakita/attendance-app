
# COACHTECH 勤怠管理システム

## アプリケーション概要

一般ユーザーの出退勤や休憩時間を記録し、管理者がスタッフの勤怠情報を管理するためのアプリケーションです。

一般ユーザーは勤怠の打刻、勤怠情報の確認、修正申請を行うことができます。
管理者はスタッフの勤怠情報の確認・修正、修正申請の承認、CSV出力を行うことができます。

また、勤怠情報を取得する読み取り専用のREST APIを実装しています。

## 使用技術

- PHP 8.5.6
- Laravel 10.50.4
- MySQL 8.4
- Laravel Fortify
- Laravel Sail
- Docker / Docker Compose
- Blade
- HTML / CSS / JavaScript
- Vite 5.4.21
- PHPUnit

## ER図

```mermaid
erDiagram
    users ||--o{ attendance_records : "勤怠記録"
    users ||--o{ attendance_correction_requests : "修正申請"
    users |o--o{ attendance_correction_requests : "承認"
    attendance_records ||--o{ break_times : "休憩"
    attendance_records ||--o{ attendance_correction_requests : "修正申請"
    attendance_correction_requests ||--o{ attendance_correction_breaks : "休憩修正"

    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        text two_factor_secret
        text two_factor_recovery_codes
        timestamp two_factor_confirmed_at
        varchar remember_token
        timestamp created_at
        timestamp updated_at
        varchar role
    }

    attendance_records {
        bigint id PK
        bigint user_id FK
        date date
        time clock_in
        time clock_out
        varchar comment
        timestamp created_at
        timestamp updated_at
    }

    break_times {
        bigint id PK
        bigint attendance_record_id FK
        time break_start
        time break_end
        timestamp created_at
        timestamp updated_at
    }

    attendance_correction_requests {
        bigint id PK
        bigint attendance_record_id FK
        bigint user_id FK
        time requested_clock_in
        time requested_clock_out
        varchar comment
        varchar status
        bigint approved_by FK
        timestamp approved_at
        timestamp created_at
        timestamp updated_at
    }

    attendance_correction_breaks {
        bigint id PK
        bigint attendance_correction_request_id FK
        time break_start
        time break_end
        timestamp created_at
        timestamp updated_at
    }
```

### テーブル設計の補足

- attendance_recordsのuser_idとdateには複合UNIQUE制約を設定しています。
- 1ユーザーにつき1日1件の勤怠記録を登録できます。
- 1件の勤怠記録に対して複数の休憩記録を登録できます。
- 修正申請のapproved_byはNULLを許容し、未承認の状態を管理します。
- usersのroleによって一般ユーザーと管理者を区別します。
- ER図では業務用テーブルを記載し、Laravel標準のシステム管理用テーブルは省略しています。

## 環境構築

### 前提条件

- Git
- Docker
- Docker Compose

Docker Desktopを使用する場合は、事前に起動してください。

### 1. リポジトリのクローン

```bash
git clone https://github.com/a-wakita/attendance-app.git
cd attendance-app
```

### 2. Composerパッケージのインストール

```bash
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php84-composer:latest \
    composer install --ignore-platform-reqs
```

    
### 3. 環境変数の設定

```bash
cp .env.example .env
```

.envのデータベース設定を確認してください。

```dotenv
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password
```

上記はローカル開発環境用の設定です。

### 4. Dockerコンテナの起動

```bash
./vendor/bin/sail up -d
```

### 5. アプリケーションキーの生成

```bash
./vendor/bin/sail artisan key:generate
```

### 6. マイグレーション・シーディング

```bash
./vendor/bin/sail artisan migrate --seed
```

### 7. フロントエンドの環境構築

```bash
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

Viteを起動した状態でブラウザからアクセスしてください。

## URL

### 一般ユーザー

| 画面 | URL |
| --- | --- |
| 会員登録 | http://localhost/register |
| ログイン | http://localhost/login |
| 勤怠打刻 | http://localhost/attendance |
| 勤怠一覧 | http://localhost/attendance/list |
| 申請一覧 | http://localhost/stamp_correction_request/list |

### 管理者

| 画面 | URL |
| --- | --- |
| ログイン | http://localhost/admin/login |
| 勤怠一覧 | http://localhost/admin/attendance/list |
| スタッフ一覧 | http://localhost/admin/staff/list |
| 申請一覧 | http://localhost/stamp_correction_request/list |

### 開発用ツール

| ツール | URL |
| --- | --- |
| phpMyAdmin | http://localhost:8080 |
| Mailpit | http://localhost:8025 |

## テストアカウント

シーディング実行後、以下のアカウントでログインできます。

| 権限 | 氏名 | メールアドレス | パスワード |
| --- | --- | --- | --- |
| 一般ユーザー | 山田太郎 | user1@example.com | password |
| 一般ユーザー | 田中花子 | user2@example.com | password |
| 管理者 | 管理助 | user3@example.com | password |

## 実装機能

### 一般ユーザー

- 会員登録
- ログイン・ログアウト
- 現在日時・勤務ステータスの表示
- 出勤・退勤打刻
- 休憩開始・終了打刻
- 月別勤怠一覧表示
- 勤怠詳細表示
- 勤怠修正申請
- 承認待ち・承認済み申請一覧表示

### 管理者

- ログイン・ログアウト
- 日別勤怠一覧表示
- 勤怠詳細表示・修正
- スタッフ一覧表示
- スタッフ別月次勤怠一覧表示
- 勤怠修正申請一覧表示
- 勤怠修正申請の承認
- スタッフ別月次勤怠情報のCSV出力

### CSV出力

1. 管理者アカウントでログインします。
2. スタッフ一覧から対象スタッフの勤怠一覧を表示します。
3. 対象年月を選択します。
4. CSV出力ボタンを押します。

出力項目は日付、出勤、退勤、休憩、合計です。
文字コードはUTF-8（BOM付き）です。

## API仕様

勤怠情報の読み取り専用REST APIを実装しています。

### ベースURL

http://localhost/api/v1

### エンドポイント

| HTTPメソッド | エンドポイント | 機能 |
| --- | --- | --- |
| GET | /attendance-records | 勤怠一覧取得 |
| GET | /attendance-records/{id} | 勤怠詳細取得 |

### 一覧取得のクエリパラメータ

| パラメータ | 内容 |
| --- | --- |
| user_id | ユーザーID |
| date | 対象日（YYYY-MM-DD） |
| month | 対象年月（YYYY-MM） |
| page | ページ番号 |
| per_page | 1ページの取得件数（1〜100件、初期値20件） |

### API実行例

勤怠一覧取得

```bash
curl -H "Accept: application/json" \
    "http://localhost/api/v1/attendance-records"
```

年月指定

```bash
curl -H "Accept: application/json" \
    "http://localhost/api/v1/attendance-records?month=2026-11"
```

勤怠詳細取得

```bash
curl -H "Accept: application/json" \
    "http://localhost/api/v1/attendance-records/1"
```

詳細取得時のIDは、一覧取得で確認したIDに置き換えてください。

### HTTPステータスコード

| ステータスコード | 内容 |
| --- | --- |
| 200 | 取得成功 |
| 404 | 対象の勤怠情報が存在しない |
| 422 | バリデーションエラー |

勤怠情報が存在しない場合のレスポンス

```json
{
    "error": "勤怠情報が見つかりませんでした。"
}
```

APIは課題のローカル開発環境での動作確認を目的としています。
実際の個人情報を含む環境への公開は想定していません。

## テスト

PHPUnitを使用してテストを実装しています。

### テスト実行方法

```bash
./vendor/bin/sail test
```

### テスト対象

- 会員登録
- 一般ユーザーログイン
- 管理者ログイン
- 勤怠打刻
- 勤務ステータス
- 休憩打刻
- 勤怠一覧・詳細表示
- 勤怠修正申請
- 管理者による勤怠管理
- スタッフ情報取得
- 修正申請承認
- CSV出力
- 勤怠情報取得API

### テスト実行結果

- Passed: 93
- Assertions: 431
- Failed: 0
- Deprecated: 2

PHP 8.5環境で非推奨警告が発生していますが、テストの失敗はありません。

## 開発環境の停止

Viteを起動しているターミナルでCtrl+Cを押した後、以下のコマンドを実行してください。

```bash
./vendor/bin/sail down
```

## 作成者

a-wakita
