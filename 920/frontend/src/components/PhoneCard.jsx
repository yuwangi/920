import React from 'react';

const PhoneCard = ({ phone, onExclude, showExcludeBtn = false, onEdit }) => {
  return (
    <div className="bg-white/80 backdrop-blur-sm rounded-xl p-6 shadow-lg hover:shadow-2xl transform hover:-translate-y-1 transition-all duration-300 border border-gray-100 animate-fade-in">
      <div className="space-y-3">
        <div className="flex justify-between items-start">
          <div>
            <h3 className="text-xl font-bold text-gray-800 mb-1">
              {phone.name || '未知'}
            </h3>
            <p className="text-primary font-mono text-lg">{phone.phone || '未知'}</p>
          </div>
          {showExcludeBtn && phone.excluded_id === null && (
            <button
              onClick={() => onExclude(phone.id)}
              className="px-3 py-1 text-sm bg-red-100 text-red-600 rounded-lg hover:bg-red-200 transition-colors"
            >
              排除
            </button>
          )}
        </div>

        {phone.company && (
          <div className="flex items-center text-gray-600">
            <span className="text-sm">🏢 {phone.company}</span>
          </div>
        )}

        {phone.address && (
          <div className="flex items-center text-gray-600">
            <span className="text-sm">📍 {phone.address}</span>
          </div>
        )}

        {phone.note && (
          <div className="mt-2 px-3 py-1 bg-blue-50 text-blue-700 text-sm rounded-lg inline-block">
            {phone.note}
          </div>
        )}

        {phone.excluded_at && (
          <div className="mt-2 px-3 py-1 bg-red-50 text-red-700 text-sm rounded-lg">
            已排除 · {new Date(phone.excluded_at).toLocaleString('zh-CN')}
          </div>
        )}

        {onEdit && (
          <div className="mt-4 flex gap-2">
            <button
              onClick={() => onEdit(phone)}
              className="flex-1 px-4 py-2 bg-primary text-white rounded-lg hover:bg-primary/90 transition-colors"
            >
              编辑
            </button>
          </div>
        )}
      </div>
    </div>
  );
};

export default PhoneCard;
