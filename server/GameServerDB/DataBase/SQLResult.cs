using System;
using System.Data;
using System.Globalization;

namespace GameServerDB
{
    public class SQLResult : DataTable
    {
        public int Count { get; set; }

        public T Read<T>(int row, string columnName, int number = 0)
        {
            if (row < 0 || row >= Rows.Count)
                throw new IndexOutOfRangeException("SQLResult row does not exist.");

            string field = columnName + (number != 0 ? (1 + number).ToString(CultureInfo.InvariantCulture) : "");
            object value = Rows[row][field];

            if (value == null || value == DBNull.Value)
                return default(T);

            Type targetType = Nullable.GetUnderlyingType(typeof(T)) ?? typeof(T);

            if (targetType == typeof(string))
                return (T)(object)Convert.ToString(value, CultureInfo.InvariantCulture);

            if (targetType.IsEnum)
                return (T)Enum.ToObject(targetType, value);

            return (T)Convert.ChangeType(value, targetType, CultureInfo.InvariantCulture);
        }

        public object[] ReadAllValuesFromField(string columnName)
        {
            object[] obj = new object[Rows.Count];
            for (int i = 0; i < Rows.Count; i++)
                obj[i] = Rows[i][columnName] == DBNull.Value ? null : Rows[i][columnName];

            return obj;
        }
    }
}