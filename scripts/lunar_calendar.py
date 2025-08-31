from korean_lunar_calendar import KoreanLunarCalendar
import sys
import json

def convert_date(date_str):
    try:
        year = int(date_str[:4])
        month = int(date_str[4:6])
        day = int(date_str[6:8])

        calendar = KoreanLunarCalendar()

        calendar.setSolarDate(year, month, day)

        result = {
            'lunar': {
                'year': calendar.lunarYear,
                'month': calendar.lunarMonth,
                'day': calendar.lunarDay,
                'is_leap_month': calendar.isIntercalation
            },
        }

        print(json.dumps(result, ensure_ascii=False))

    except Exception as e:
        print(json.dumps({'error': str(e)}, ensure_ascii=False))

if __name__ == "__main__":
    if len(sys.argv) < 2:
        print(json.dumps({'error': '날짜와 변환 타입이 필요합니다.'}, ensure_ascii=False))
    else:
        date_str = sys.argv[1]
        convert_date(date_str)
