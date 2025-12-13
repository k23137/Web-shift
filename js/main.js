// js/main.js

// Supabaseクライアントの初期化
// ※ご自身のURLとAnon Keyに書き換えてください
const supabaseUrl = 'YOUR_SUPABASE_URL';
const supabaseKey = 'YOUR_SUPABASE_ANON_KEY';
const supabase = supabase.createClient(supabaseUrl, supabaseKey);

// currentUserを保持する変数
let currentUser = null;

document.addEventListener('DOMContentLoaded', async () => {
    // ユーザー情報の取得（ローカルストレージや認証から取得する想定）
    const storedUser = localStorage.getItem('shift_app_user');
    if (!storedUser) {
        window.location.href = 'index.html'; // ログイン画面へ
        return;
    }
    currentUser = JSON.parse(storedUser);
    document.getElementById('user-name-display').textContent = `${currentUser.name} さんのシフト提出`;

    // 期間選択肢の生成
    await generatePeriodOptions();

    // 期間変更時のイベントリスナー
    document.getElementById('shift-period').addEventListener('change', loadShiftTable);

    // 提出ボタン
    document.getElementById('submit-shift').addEventListener('click', submitShift);
});

// シフト期間のセレクトボックス生成
async function generatePeriodOptions() {
    const select = document.getElementById('shift-period');
    select.innerHTML = '';

    // 次の木曜日を探す（あるいは運用に合わせて調整）
    const today = new Date();
    const dayOfWeek = today.getDay();
    const daysUntilThursday = (4 - dayOfWeek + 7) % 7; 
    // 直近の木曜日を基準とする例
    let startDate = new Date(today);
    startDate.setDate(today.getDate() + daysUntilThursday); // 次の木曜

    // 過去・未来含めていくつか選択肢を作る（例として直近のものを表示）
    // 実際には固定の運用開始日がある場合はそこから計算
    // ここでは簡易的に「今回の対象期間」として12/18を含むリストを生成する例にします
    
    // 【重要】今回の12/18開始の選択肢を明示的に作成する例
    // 実際の運用に合わせてループ処理などで生成してください
    const periods = [
        '2025-12-04',
        '2025-12-18', // ★今回の対象
        '2026-01-08'
    ];

    periods.forEach(dateStr => {
        const option = document.createElement('option');
        option.value = dateStr;
        
        // 表示ラベルの計算
        const start = new Date(dateStr);
        // ★変更点：12/18開始なら21日間(3週間)、それ以外は14日間
        const daysDuration = (dateStr === '2025-12-18') ? 21 : 14;
        
        const end = new Date(start);
        end.setDate(start.getDate() + daysDuration - 1);
        
        option.textContent = `${formatDate(start)} 〜 ${formatDate(end)}`;
        select.appendChild(option);
    });

    // 初期表示
    loadShiftTable();
}

// シフト入力テーブルの描画
async function loadShiftTable() {
    const periodStart = document.getElementById('shift-period').value;
    const tbody = document.querySelector('#shift-table tbody');
    tbody.innerHTML = '';

    // 開始日
    const startDate = new Date(periodStart);
    
    // ★変更点：期間の日数判定（12/18開始なら21日分）
    const daysToShow = (periodStart === '2025-12-18') ? 21 : 14;

    // 既存のシフトデータを取得（修正用）
    const { data: existingShifts, error } = await supabase
        .from('shifts')
        .select('*')
        .eq('user_id', currentUser.id)
        .gte('date', periodStart);

    // 特別営業日・休業日マスタを取得
    const { data: specialDays } = await supabase
        .from('special_days')
        .select('*');

    // 日付ループ
    for (let i = 0; i < daysToShow; i++) {
        const current = new Date(startDate);
        current.setDate(startDate.getDate() + i);
        const dateStr = current.toISOString().split('T')[0];

        // 特別日設定の確認
        const specialSetting = specialDays?.find(d => d.special_date === dateStr);
        
        // 休業日（is_openがfalse）なら行を作らない（スキップ）
        if (specialSetting && specialSetting.is_open === false) {
            continue;
        }

        const tr = document.createElement('tr');
        
        // 日付セル
        const tdDate = document.createElement('td');
        tdDate.textContent = `${current.getMonth() + 1}/${current.getDate()} (${getDayName(current)})`;
        if (specialSetting) {
            tdDate.style.color = 'red'; // 特別営業日は赤字など
        }
        tr.appendChild(tdDate);

        // 既存データの検索
        const savedShift = existingShifts?.find(s => s.date === dateStr);
        const dayVal = savedShift ? savedShift.day_shift : false;
        const nightVal = savedShift ? savedShift.night_shift : false;

        // 昼シフト入力欄
        const tdDay = document.createElement('td');
        const checkDay = document.createElement('input');
        checkDay.type = 'checkbox';
        checkDay.className = 'shift-checkbox day-check';
        checkDay.dataset.date = dateStr;
        checkDay.checked = dayVal;
        tdDay.appendChild(checkDay);
        tr.appendChild(tdDay);

        // 夜シフト入力欄
        const tdNight = document.createElement('td');
        
        // ★変更点：12/30, 12/31 は「昼のみ営業」なので夜の入力を隠す
        if (dateStr === '2025-12-30' || dateStr === '2025-12-31') {
            tdNight.textContent = 'ー'; // 入力不可の表示
            tdNight.style.backgroundColor = '#f0f0f0';
        } else {
            const checkNight = document.createElement('input');
            checkNight.type = 'checkbox';
            checkNight.className = 'shift-checkbox night-check';
            checkNight.dataset.date = dateStr;
            checkNight.checked = nightVal;
            tdNight.appendChild(checkNight);
        }
        tr.appendChild(tdNight);

        tbody.appendChild(tr);
    }
}

// シフト提出処理
async function submitShift() {
    const periodStart = document.getElementById('shift-period').value;
    const inputs = document.querySelectorAll('.shift-checkbox'); // 全チェックボックス
    
    // データを整形
    const shiftsToUpsert = [];
    
    // 日付ごとにまとめるためのマップ
    const shiftMap = {};

    inputs.forEach(input => {
        const date = input.dataset.date;
        if (!shiftMap[date]) {
            shiftMap[date] = { user_id: currentUser.id, date: date, day_shift: false, night_shift: false };
        }
        
        if (input.classList.contains('day-check')) {
            shiftMap[date].day_shift = input.checked;
        } else if (input.classList.contains('night-check')) {
            shiftMap[date].night_shift = input.checked;
        }
    });

    // 配列に変換
    Object.values(shiftMap).forEach(item => {
        shiftsToUpsert.push(item);
    });
    
    // ★重要: 12/30, 31の夜データがUI上にないのでfalseのまま送信される（これでOK）

    // Supabaseへ送信
    const { data, error } = await supabase
        .from('shifts')
        .upsert(shiftsToUpsert, { onConflict: 'user_id, date' });

    if (error) {
        alert('エラーが発生しました: ' + error.message);
    } else {
        alert('シフトを提出しました！');
    }
}

// ユーティリティ：日付フォーマット
function formatDate(date) {
    return `${date.getMonth() + 1}/${date.getDate()}`;
}

// ユーティリティ：曜日取得
function getDayName(date) {
    const days = ['日', '月', '火', '水', '木', '金', '土'];
    return days[date.getDay()];
}