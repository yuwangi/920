import React from 'react';

const SearchBar = ({ value, onChange, onSearch, placeholder = '搜索姓名、电话或公司...' }) => {
  const handleKeyPress = (e) => {
    if (e.key === 'Enter') {
      onSearch();
    }
  };

  return (
    <div className="relative">
      <input
        type="text"
        value={value}
        onChange={(e) => onChange(e.target.value)}
        onKeyPress={handleKeyPress}
        placeholder={placeholder}
        className="w-full px-6 py-4 pr-32 text-lg rounded-2xl border-2 border-gray-200 focus:border-primary focus:outline-none focus:ring-4 focus:ring-primary/20 transition-all shadow-lg bg-white/90 backdrop-blur-sm"
      />
      <button
        onClick={onSearch}
        className="absolute right-2 top-1/2 -translate-y-1/2 px-8 py-3 bg-gradient-to-r from-primary to-secondary text-white rounded-xl hover:shadow-xl transform hover:scale-105 transition-all duration-200 font-medium"
      >
        搜索
      </button>
    </div>
  );
};

export default SearchBar;
