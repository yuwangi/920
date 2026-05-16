import React, { useEffect, useState } from 'react';
import { getHotKeywords } from '../services/api';

const HotKeywords = ({ onKeywordClick }) => {
  const [keywords, setKeywords] = useState([]);
  const [loading, setLoading] = useState(true);

  useEffect(() => {
    loadKeywords();
  }, []);

  const loadKeywords = async () => {
    try {
      const response = await getHotKeywords();
      if (response.success) {
        setKeywords(response.data);
      }
    } catch (error) {
      console.error('Failed to load hot keywords:', error);
    } finally {
      setLoading(false);
    }
  };

  if (loading || keywords.length === 0) {
    return null;
  }

  return (
    <div className="mb-8">
      <h3 className="text-sm font-medium text-gray-600 mb-3">🔥 热门搜索</h3>
      <div className="flex flex-wrap gap-2">
        {keywords.map((item, index) => (
          <button
            key={index}
            onClick={() => onKeywordClick(item.keyword)}
            className="px-4 py-2 bg-white/70 hover:bg-white border border-gray-200 rounded-full text-sm text-gray-700 hover:text-primary hover:border-primary transition-all duration-200 shadow-sm hover:shadow-md transform hover:scale-105"
          >
            {item.keyword}
            <span className="ml-2 text-xs text-gray-400">{item.search_count}</span>
          </button>
        ))}
      </div>
    </div>
  );
};

export default HotKeywords;
