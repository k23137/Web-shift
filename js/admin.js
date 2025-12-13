// js/admin.js

// Supabase設定（main.jsと同じもの）
const supabaseUrl = 'YOUR_SUPABASE_URL';
const supabaseKey = 'YOUR_SUPABASE_ANON_KEY';
const supabase = supabase.createClient(supabaseUrl, supabaseKey);

document.addEventListener('DOMContentLoaded', async () => {
    // 期間選択肢の生成
    await generateAdminPeriodOptions();

    // 表示ボタンイベント
    document.getElementById('load-admin-table').addEventListener('click', renderAdminTable);
});

// 期間セレクトボックス（main.jsとほぼ同じロジック）
async function generateAdminPeriodOptions() {
    const select = document.getElementById('admin-period');
    // ... main.jsと同様に選択肢を生成 ...
    // 簡易的に固定リストで実装例を書きます
    const periods = ['2025-12-04', '2025-12-18', '2026-01-08'];
    
    periods.forEach(dateStr => {
        const option = document.createElement('option');
        option.value = dateStr;
        option.textContent = dateStr; // 管理画面は日付表示だけでシンプルに
        select.appendChild(option);
    });
}

// 管理者テーブル描画
async function renderAdminTable() {
    const periodStart = document.getElementById('admin-period').value;
    const theadRow = document.querySelector('#admin-table thead tr');
    const tbody = document.querySelector('#admin-table tbody');
    
    // クリア
    theadRow.innerHTML = '<th>スタッフ名</th>';
    tbody.innerHTML = '';

    // ★変更点：期間の日数判定（12/18開始なら21日分）
    const daysToShow = (periodStart === '2025-12-18') ? 21 : 14;
    const startDate = new Date(periodStart);

    // 休業日情報の取得
    const { data: specialDays } = await supabase.from('special_days').select('*');

    // 1. ヘッダー（日付列）の作成
    const validDates = []; // 営業日だけを格納する配列

    for (let i = 0; i < daysToShow; i++) {
        const current = new Date(startDate);
        current.setDate(startDate.getDate() + i);
        const dateStr = current.toISOString().split('T')[0];

        // 休業日はスキップ
        const special = specialDays?.find(d => d.special_date === dateStr);
        if (special && special.is_open === false) {
            continue;
        }

        validDates.push(dateStr); // 有効な日付として記録

        const th = document.createElement('th');
        th.textContent = `${current.getMonth() + 1}/${current.getDate()}`;
        
        // ★変更点：12/30, 31の表示調整（昼のみとわかるように色付けなど）
        if (dateStr === '2025-12-30' || dateStr === '2025-12-31') {
            th.style.backgroundColor = '#fff3cd'; // 薄い黄色などで注意喚起
            th.title = "昼のみ営業";
        }
        theadRow.appendChild(th);
    }

    // 2. スタッフとシフトデータの取得
    // ユーザー一覧
    const { data: users } = await supabase.from('users').select('*');
    // シフトデータ
    const { data: shifts } = await supabase
        .from('shifts')
        .select('*')
        .gte('date', periodStart);

    // 3. 行の生成
    users.forEach(user => {
        const tr = document.createElement('tr');
        
        // 名前セル
        const tdName = document.createElement('td');
        tdName.textContent = user.name;
        tr.appendChild(tdName);

        // 各日付のセル
        validDates.forEach(dateStr => {
            const td = document.createElement('td');
            
            // 該当するシフトを探す
            const shift = shifts.find(s => s.user_id === user.id && s.date === dateStr);
            
            let content = '';
            if (shift) {
                if (shift.day_shift) content += '昼';
                if (shift.night_shift) {
                    if (content) content += '/';
                    content += '夜';
                }
            }
            
            // ★変更点：12/30, 31で「夜」が入っていたらエラー表示または無視するロジック
            // （提出画面でブロックしているので基本入らないが、表示上も考慮）
            if ((dateStr === '2025-12-30' || dateStr === '2025-12-31') && shift?.night_shift) {
                 // 万が一データがあっても表示しない、または注釈をつける
                 content = content.replace('/夜', '').replace('夜', '');
            }

            td.textContent = content || '-';
            td.style.textAlign = 'center';
            tr.appendChild(td);
        });

        tbody.appendChild(tr);
    });
}