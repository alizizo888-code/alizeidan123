import{createRequire as __c}from'module';const require=__c(import.meta.url);
var __create = Object.create;
var __defProp = Object.defineProperty;
var __getOwnPropDesc = Object.getOwnPropertyDescriptor;
var __getOwnPropNames = Object.getOwnPropertyNames;
var __getProtoOf = Object.getPrototypeOf;
var __hasOwnProp = Object.prototype.hasOwnProperty;
var __require = /* @__PURE__ */ ((x) => typeof require !== "undefined" ? require : typeof Proxy !== "undefined" ? new Proxy(x, {
  get: (a, b) => (typeof require !== "undefined" ? require : a)[b]
}) : x)(function(x) {
  if (typeof require !== "undefined") return require.apply(this, arguments);
  throw Error('Dynamic require of "' + x + '" is not supported');
});
var __esm = (fn, res, err) => function __init() {
  if (err) throw err[0];
  try {
    return fn && (res = (0, fn[__getOwnPropNames(fn)[0]])(fn = 0)), res;
  } catch (e) {
    throw err = [e], e;
  }
};
var __commonJS = (cb, mod) => function __require2() {
  try {
    return mod || (0, cb[__getOwnPropNames(cb)[0]])((mod = { exports: {} }).exports, mod), mod.exports;
  } catch (e) {
    throw mod = 0, e;
  }
};
var __copyProps = (to, from, except, desc) => {
  if (from && typeof from === "object" || typeof from === "function") {
    for (let key of __getOwnPropNames(from))
      if (!__hasOwnProp.call(to, key) && key !== except)
        __defProp(to, key, { get: () => from[key], enumerable: !(desc = __getOwnPropDesc(from, key)) || desc.enumerable });
  }
  return to;
};
var __toESM = (mod, isNodeMode, target) => (target = mod != null ? __create(__getProtoOf(mod)) : {}, __copyProps(
  // If the importer is in node compatibility mode or this is not an ESM
  // file that has been converted to a CommonJS file using a Babel-
  // compatible transform (i.e. "__esModule" has not been set), then set
  // "default" to the CommonJS "module.exports" for node compatibility.
  isNodeMode || !mod || !mod.__esModule ? __defProp(target, "default", { value: mod, enumerable: true }) : target,
  mod
));

// <define:import.meta.env>
var define_import_meta_env_default;
var init_define_import_meta_env = __esm({
  "<define:import.meta.env>"() {
    define_import_meta_env_default = { BASE_URL: "/wp-content/plugins/oxygen-ac-automation-new/app/" };
  }
});

// node_modules/qrcode/lib/can-promise.js
var require_can_promise = __commonJS({
  "node_modules/qrcode/lib/can-promise.js"(exports, module) {
    init_define_import_meta_env();
    module.exports = function() {
      return typeof Promise === "function" && Promise.prototype && Promise.prototype.then;
    };
  }
});

// node_modules/qrcode/lib/core/utils.js
var require_utils = __commonJS({
  "node_modules/qrcode/lib/core/utils.js"(exports) {
    init_define_import_meta_env();
    var toSJISFunction;
    var CODEWORDS_COUNT = [
      0,
      // Not used
      26,
      44,
      70,
      100,
      134,
      172,
      196,
      242,
      292,
      346,
      404,
      466,
      532,
      581,
      655,
      733,
      815,
      901,
      991,
      1085,
      1156,
      1258,
      1364,
      1474,
      1588,
      1706,
      1828,
      1921,
      2051,
      2185,
      2323,
      2465,
      2611,
      2761,
      2876,
      3034,
      3196,
      3362,
      3532,
      3706
    ];
    exports.getSymbolSize = function getSymbolSize(version) {
      if (!version) throw new Error('"version" cannot be null or undefined');
      if (version < 1 || version > 40) throw new Error('"version" should be in range from 1 to 40');
      return version * 4 + 17;
    };
    exports.getSymbolTotalCodewords = function getSymbolTotalCodewords(version) {
      return CODEWORDS_COUNT[version];
    };
    exports.getBCHDigit = function(data) {
      let digit = 0;
      while (data !== 0) {
        digit++;
        data >>>= 1;
      }
      return digit;
    };
    exports.setToSJISFunction = function setToSJISFunction(f) {
      if (typeof f !== "function") {
        throw new Error('"toSJISFunc" is not a valid function.');
      }
      toSJISFunction = f;
    };
    exports.isKanjiModeEnabled = function() {
      return typeof toSJISFunction !== "undefined";
    };
    exports.toSJIS = function toSJIS(kanji) {
      return toSJISFunction(kanji);
    };
  }
});

// node_modules/qrcode/lib/core/error-correction-level.js
var require_error_correction_level = __commonJS({
  "node_modules/qrcode/lib/core/error-correction-level.js"(exports) {
    init_define_import_meta_env();
    exports.L = { bit: 1 };
    exports.M = { bit: 0 };
    exports.Q = { bit: 3 };
    exports.H = { bit: 2 };
    function fromString(string) {
      if (typeof string !== "string") {
        throw new Error("Param is not a string");
      }
      const lcStr = string.toLowerCase();
      switch (lcStr) {
        case "l":
        case "low":
          return exports.L;
        case "m":
        case "medium":
          return exports.M;
        case "q":
        case "quartile":
          return exports.Q;
        case "h":
        case "high":
          return exports.H;
        default:
          throw new Error("Unknown EC Level: " + string);
      }
    }
    exports.isValid = function isValid(level) {
      return level && typeof level.bit !== "undefined" && level.bit >= 0 && level.bit < 4;
    };
    exports.from = function from(value, defaultValue) {
      if (exports.isValid(value)) {
        return value;
      }
      try {
        return fromString(value);
      } catch (e) {
        return defaultValue;
      }
    };
  }
});

// node_modules/qrcode/lib/core/bit-buffer.js
var require_bit_buffer = __commonJS({
  "node_modules/qrcode/lib/core/bit-buffer.js"(exports, module) {
    init_define_import_meta_env();
    function BitBuffer() {
      this.buffer = [];
      this.length = 0;
    }
    BitBuffer.prototype = {
      get: function(index) {
        const bufIndex = Math.floor(index / 8);
        return (this.buffer[bufIndex] >>> 7 - index % 8 & 1) === 1;
      },
      put: function(num2, length) {
        for (let i = 0; i < length; i++) {
          this.putBit((num2 >>> length - i - 1 & 1) === 1);
        }
      },
      getLengthInBits: function() {
        return this.length;
      },
      putBit: function(bit) {
        const bufIndex = Math.floor(this.length / 8);
        if (this.buffer.length <= bufIndex) {
          this.buffer.push(0);
        }
        if (bit) {
          this.buffer[bufIndex] |= 128 >>> this.length % 8;
        }
        this.length++;
      }
    };
    module.exports = BitBuffer;
  }
});

// node_modules/qrcode/lib/core/bit-matrix.js
var require_bit_matrix = __commonJS({
  "node_modules/qrcode/lib/core/bit-matrix.js"(exports, module) {
    init_define_import_meta_env();
    function BitMatrix(size) {
      if (!size || size < 1) {
        throw new Error("BitMatrix size must be defined and greater than 0");
      }
      this.size = size;
      this.data = new Uint8Array(size * size);
      this.reservedBit = new Uint8Array(size * size);
    }
    BitMatrix.prototype.set = function(row, col, value, reserved) {
      const index = row * this.size + col;
      this.data[index] = value;
      if (reserved) this.reservedBit[index] = true;
    };
    BitMatrix.prototype.get = function(row, col) {
      return this.data[row * this.size + col];
    };
    BitMatrix.prototype.xor = function(row, col, value) {
      this.data[row * this.size + col] ^= value;
    };
    BitMatrix.prototype.isReserved = function(row, col) {
      return this.reservedBit[row * this.size + col];
    };
    module.exports = BitMatrix;
  }
});

// node_modules/qrcode/lib/core/alignment-pattern.js
var require_alignment_pattern = __commonJS({
  "node_modules/qrcode/lib/core/alignment-pattern.js"(exports) {
    init_define_import_meta_env();
    var getSymbolSize = require_utils().getSymbolSize;
    exports.getRowColCoords = function getRowColCoords(version) {
      if (version === 1) return [];
      const posCount = Math.floor(version / 7) + 2;
      const size = getSymbolSize(version);
      const intervals = size === 145 ? 26 : Math.ceil((size - 13) / (2 * posCount - 2)) * 2;
      const positions = [size - 7];
      for (let i = 1; i < posCount - 1; i++) {
        positions[i] = positions[i - 1] - intervals;
      }
      positions.push(6);
      return positions.reverse();
    };
    exports.getPositions = function getPositions(version) {
      const coords = [];
      const pos = exports.getRowColCoords(version);
      const posLength = pos.length;
      for (let i = 0; i < posLength; i++) {
        for (let j = 0; j < posLength; j++) {
          if (i === 0 && j === 0 || // top-left
          i === 0 && j === posLength - 1 || // bottom-left
          i === posLength - 1 && j === 0) {
            continue;
          }
          coords.push([pos[i], pos[j]]);
        }
      }
      return coords;
    };
  }
});

// node_modules/qrcode/lib/core/finder-pattern.js
var require_finder_pattern = __commonJS({
  "node_modules/qrcode/lib/core/finder-pattern.js"(exports) {
    init_define_import_meta_env();
    var getSymbolSize = require_utils().getSymbolSize;
    var FINDER_PATTERN_SIZE = 7;
    exports.getPositions = function getPositions(version) {
      const size = getSymbolSize(version);
      return [
        // top-left
        [0, 0],
        // top-right
        [size - FINDER_PATTERN_SIZE, 0],
        // bottom-left
        [0, size - FINDER_PATTERN_SIZE]
      ];
    };
  }
});

// node_modules/qrcode/lib/core/mask-pattern.js
var require_mask_pattern = __commonJS({
  "node_modules/qrcode/lib/core/mask-pattern.js"(exports) {
    init_define_import_meta_env();
    exports.Patterns = {
      PATTERN000: 0,
      PATTERN001: 1,
      PATTERN010: 2,
      PATTERN011: 3,
      PATTERN100: 4,
      PATTERN101: 5,
      PATTERN110: 6,
      PATTERN111: 7
    };
    var PenaltyScores = {
      N1: 3,
      N2: 3,
      N3: 40,
      N4: 10
    };
    exports.isValid = function isValid(mask) {
      return mask != null && mask !== "" && !isNaN(mask) && mask >= 0 && mask <= 7;
    };
    exports.from = function from(value) {
      return exports.isValid(value) ? parseInt(value, 10) : void 0;
    };
    exports.getPenaltyN1 = function getPenaltyN1(data) {
      const size = data.size;
      let points = 0;
      let sameCountCol = 0;
      let sameCountRow = 0;
      let lastCol = null;
      let lastRow = null;
      for (let row = 0; row < size; row++) {
        sameCountCol = sameCountRow = 0;
        lastCol = lastRow = null;
        for (let col = 0; col < size; col++) {
          let module2 = data.get(row, col);
          if (module2 === lastCol) {
            sameCountCol++;
          } else {
            if (sameCountCol >= 5) points += PenaltyScores.N1 + (sameCountCol - 5);
            lastCol = module2;
            sameCountCol = 1;
          }
          module2 = data.get(col, row);
          if (module2 === lastRow) {
            sameCountRow++;
          } else {
            if (sameCountRow >= 5) points += PenaltyScores.N1 + (sameCountRow - 5);
            lastRow = module2;
            sameCountRow = 1;
          }
        }
        if (sameCountCol >= 5) points += PenaltyScores.N1 + (sameCountCol - 5);
        if (sameCountRow >= 5) points += PenaltyScores.N1 + (sameCountRow - 5);
      }
      return points;
    };
    exports.getPenaltyN2 = function getPenaltyN2(data) {
      const size = data.size;
      let points = 0;
      for (let row = 0; row < size - 1; row++) {
        for (let col = 0; col < size - 1; col++) {
          const last = data.get(row, col) + data.get(row, col + 1) + data.get(row + 1, col) + data.get(row + 1, col + 1);
          if (last === 4 || last === 0) points++;
        }
      }
      return points * PenaltyScores.N2;
    };
    exports.getPenaltyN3 = function getPenaltyN3(data) {
      const size = data.size;
      let points = 0;
      let bitsCol = 0;
      let bitsRow = 0;
      for (let row = 0; row < size; row++) {
        bitsCol = bitsRow = 0;
        for (let col = 0; col < size; col++) {
          bitsCol = bitsCol << 1 & 2047 | data.get(row, col);
          if (col >= 10 && (bitsCol === 1488 || bitsCol === 93)) points++;
          bitsRow = bitsRow << 1 & 2047 | data.get(col, row);
          if (col >= 10 && (bitsRow === 1488 || bitsRow === 93)) points++;
        }
      }
      return points * PenaltyScores.N3;
    };
    exports.getPenaltyN4 = function getPenaltyN4(data) {
      let darkCount = 0;
      const modulesCount = data.data.length;
      for (let i = 0; i < modulesCount; i++) darkCount += data.data[i];
      const k = Math.abs(Math.ceil(darkCount * 100 / modulesCount / 5) - 10);
      return k * PenaltyScores.N4;
    };
    function getMaskAt(maskPattern, i, j) {
      switch (maskPattern) {
        case exports.Patterns.PATTERN000:
          return (i + j) % 2 === 0;
        case exports.Patterns.PATTERN001:
          return i % 2 === 0;
        case exports.Patterns.PATTERN010:
          return j % 3 === 0;
        case exports.Patterns.PATTERN011:
          return (i + j) % 3 === 0;
        case exports.Patterns.PATTERN100:
          return (Math.floor(i / 2) + Math.floor(j / 3)) % 2 === 0;
        case exports.Patterns.PATTERN101:
          return i * j % 2 + i * j % 3 === 0;
        case exports.Patterns.PATTERN110:
          return (i * j % 2 + i * j % 3) % 2 === 0;
        case exports.Patterns.PATTERN111:
          return (i * j % 3 + (i + j) % 2) % 2 === 0;
        default:
          throw new Error("bad maskPattern:" + maskPattern);
      }
    }
    exports.applyMask = function applyMask(pattern, data) {
      const size = data.size;
      for (let col = 0; col < size; col++) {
        for (let row = 0; row < size; row++) {
          if (data.isReserved(row, col)) continue;
          data.xor(row, col, getMaskAt(pattern, row, col));
        }
      }
    };
    exports.getBestMask = function getBestMask(data, setupFormatFunc) {
      const numPatterns = Object.keys(exports.Patterns).length;
      let bestPattern = 0;
      let lowerPenalty = Infinity;
      for (let p = 0; p < numPatterns; p++) {
        setupFormatFunc(p);
        exports.applyMask(p, data);
        const penalty = exports.getPenaltyN1(data) + exports.getPenaltyN2(data) + exports.getPenaltyN3(data) + exports.getPenaltyN4(data);
        exports.applyMask(p, data);
        if (penalty < lowerPenalty) {
          lowerPenalty = penalty;
          bestPattern = p;
        }
      }
      return bestPattern;
    };
  }
});

// node_modules/qrcode/lib/core/error-correction-code.js
var require_error_correction_code = __commonJS({
  "node_modules/qrcode/lib/core/error-correction-code.js"(exports) {
    init_define_import_meta_env();
    var ECLevel = require_error_correction_level();
    var EC_BLOCKS_TABLE = [
      // L  M  Q  H
      1,
      1,
      1,
      1,
      1,
      1,
      1,
      1,
      1,
      1,
      2,
      2,
      1,
      2,
      2,
      4,
      1,
      2,
      4,
      4,
      2,
      4,
      4,
      4,
      2,
      4,
      6,
      5,
      2,
      4,
      6,
      6,
      2,
      5,
      8,
      8,
      4,
      5,
      8,
      8,
      4,
      5,
      8,
      11,
      4,
      8,
      10,
      11,
      4,
      9,
      12,
      16,
      4,
      9,
      16,
      16,
      6,
      10,
      12,
      18,
      6,
      10,
      17,
      16,
      6,
      11,
      16,
      19,
      6,
      13,
      18,
      21,
      7,
      14,
      21,
      25,
      8,
      16,
      20,
      25,
      8,
      17,
      23,
      25,
      9,
      17,
      23,
      34,
      9,
      18,
      25,
      30,
      10,
      20,
      27,
      32,
      12,
      21,
      29,
      35,
      12,
      23,
      34,
      37,
      12,
      25,
      34,
      40,
      13,
      26,
      35,
      42,
      14,
      28,
      38,
      45,
      15,
      29,
      40,
      48,
      16,
      31,
      43,
      51,
      17,
      33,
      45,
      54,
      18,
      35,
      48,
      57,
      19,
      37,
      51,
      60,
      19,
      38,
      53,
      63,
      20,
      40,
      56,
      66,
      21,
      43,
      59,
      70,
      22,
      45,
      62,
      74,
      24,
      47,
      65,
      77,
      25,
      49,
      68,
      81
    ];
    var EC_CODEWORDS_TABLE = [
      // L  M  Q  H
      7,
      10,
      13,
      17,
      10,
      16,
      22,
      28,
      15,
      26,
      36,
      44,
      20,
      36,
      52,
      64,
      26,
      48,
      72,
      88,
      36,
      64,
      96,
      112,
      40,
      72,
      108,
      130,
      48,
      88,
      132,
      156,
      60,
      110,
      160,
      192,
      72,
      130,
      192,
      224,
      80,
      150,
      224,
      264,
      96,
      176,
      260,
      308,
      104,
      198,
      288,
      352,
      120,
      216,
      320,
      384,
      132,
      240,
      360,
      432,
      144,
      280,
      408,
      480,
      168,
      308,
      448,
      532,
      180,
      338,
      504,
      588,
      196,
      364,
      546,
      650,
      224,
      416,
      600,
      700,
      224,
      442,
      644,
      750,
      252,
      476,
      690,
      816,
      270,
      504,
      750,
      900,
      300,
      560,
      810,
      960,
      312,
      588,
      870,
      1050,
      336,
      644,
      952,
      1110,
      360,
      700,
      1020,
      1200,
      390,
      728,
      1050,
      1260,
      420,
      784,
      1140,
      1350,
      450,
      812,
      1200,
      1440,
      480,
      868,
      1290,
      1530,
      510,
      924,
      1350,
      1620,
      540,
      980,
      1440,
      1710,
      570,
      1036,
      1530,
      1800,
      570,
      1064,
      1590,
      1890,
      600,
      1120,
      1680,
      1980,
      630,
      1204,
      1770,
      2100,
      660,
      1260,
      1860,
      2220,
      720,
      1316,
      1950,
      2310,
      750,
      1372,
      2040,
      2430
    ];
    exports.getBlocksCount = function getBlocksCount(version, errorCorrectionLevel) {
      switch (errorCorrectionLevel) {
        case ECLevel.L:
          return EC_BLOCKS_TABLE[(version - 1) * 4 + 0];
        case ECLevel.M:
          return EC_BLOCKS_TABLE[(version - 1) * 4 + 1];
        case ECLevel.Q:
          return EC_BLOCKS_TABLE[(version - 1) * 4 + 2];
        case ECLevel.H:
          return EC_BLOCKS_TABLE[(version - 1) * 4 + 3];
        default:
          return void 0;
      }
    };
    exports.getTotalCodewordsCount = function getTotalCodewordsCount(version, errorCorrectionLevel) {
      switch (errorCorrectionLevel) {
        case ECLevel.L:
          return EC_CODEWORDS_TABLE[(version - 1) * 4 + 0];
        case ECLevel.M:
          return EC_CODEWORDS_TABLE[(version - 1) * 4 + 1];
        case ECLevel.Q:
          return EC_CODEWORDS_TABLE[(version - 1) * 4 + 2];
        case ECLevel.H:
          return EC_CODEWORDS_TABLE[(version - 1) * 4 + 3];
        default:
          return void 0;
      }
    };
  }
});

// node_modules/qrcode/lib/core/galois-field.js
var require_galois_field = __commonJS({
  "node_modules/qrcode/lib/core/galois-field.js"(exports) {
    init_define_import_meta_env();
    var EXP_TABLE = new Uint8Array(512);
    var LOG_TABLE = new Uint8Array(256);
    (function initTables() {
      let x = 1;
      for (let i = 0; i < 255; i++) {
        EXP_TABLE[i] = x;
        LOG_TABLE[x] = i;
        x <<= 1;
        if (x & 256) {
          x ^= 285;
        }
      }
      for (let i = 255; i < 512; i++) {
        EXP_TABLE[i] = EXP_TABLE[i - 255];
      }
    })();
    exports.log = function log(n) {
      if (n < 1) throw new Error("log(" + n + ")");
      return LOG_TABLE[n];
    };
    exports.exp = function exp(n) {
      return EXP_TABLE[n];
    };
    exports.mul = function mul(x, y) {
      if (x === 0 || y === 0) return 0;
      return EXP_TABLE[LOG_TABLE[x] + LOG_TABLE[y]];
    };
  }
});

// node_modules/qrcode/lib/core/polynomial.js
var require_polynomial = __commonJS({
  "node_modules/qrcode/lib/core/polynomial.js"(exports) {
    init_define_import_meta_env();
    var GF = require_galois_field();
    exports.mul = function mul(p1, p2) {
      const coeff = new Uint8Array(p1.length + p2.length - 1);
      for (let i = 0; i < p1.length; i++) {
        for (let j = 0; j < p2.length; j++) {
          coeff[i + j] ^= GF.mul(p1[i], p2[j]);
        }
      }
      return coeff;
    };
    exports.mod = function mod(divident, divisor) {
      let result = new Uint8Array(divident);
      while (result.length - divisor.length >= 0) {
        const coeff = result[0];
        for (let i = 0; i < divisor.length; i++) {
          result[i] ^= GF.mul(divisor[i], coeff);
        }
        let offset = 0;
        while (offset < result.length && result[offset] === 0) offset++;
        result = result.slice(offset);
      }
      return result;
    };
    exports.generateECPolynomial = function generateECPolynomial(degree) {
      let poly = new Uint8Array([1]);
      for (let i = 0; i < degree; i++) {
        poly = exports.mul(poly, new Uint8Array([1, GF.exp(i)]));
      }
      return poly;
    };
  }
});

// node_modules/qrcode/lib/core/reed-solomon-encoder.js
var require_reed_solomon_encoder = __commonJS({
  "node_modules/qrcode/lib/core/reed-solomon-encoder.js"(exports, module) {
    init_define_import_meta_env();
    var Polynomial = require_polynomial();
    function ReedSolomonEncoder(degree) {
      this.genPoly = void 0;
      this.degree = degree;
      if (this.degree) this.initialize(this.degree);
    }
    ReedSolomonEncoder.prototype.initialize = function initialize(degree) {
      this.degree = degree;
      this.genPoly = Polynomial.generateECPolynomial(this.degree);
    };
    ReedSolomonEncoder.prototype.encode = function encode(data) {
      if (!this.genPoly) {
        throw new Error("Encoder not initialized");
      }
      const paddedData = new Uint8Array(data.length + this.degree);
      paddedData.set(data);
      const remainder = Polynomial.mod(paddedData, this.genPoly);
      const start = this.degree - remainder.length;
      if (start > 0) {
        const buff = new Uint8Array(this.degree);
        buff.set(remainder, start);
        return buff;
      }
      return remainder;
    };
    module.exports = ReedSolomonEncoder;
  }
});

// node_modules/qrcode/lib/core/version-check.js
var require_version_check = __commonJS({
  "node_modules/qrcode/lib/core/version-check.js"(exports) {
    init_define_import_meta_env();
    exports.isValid = function isValid(version) {
      return !isNaN(version) && version >= 1 && version <= 40;
    };
  }
});

// node_modules/qrcode/lib/core/regex.js
var require_regex = __commonJS({
  "node_modules/qrcode/lib/core/regex.js"(exports) {
    init_define_import_meta_env();
    var numeric = "[0-9]+";
    var alphanumeric = "[A-Z $%*+\\-./:]+";
    var kanji = "(?:[u3000-u303F]|[u3040-u309F]|[u30A0-u30FF]|[uFF00-uFFEF]|[u4E00-u9FAF]|[u2605-u2606]|[u2190-u2195]|u203B|[u2010u2015u2018u2019u2025u2026u201Cu201Du2225u2260]|[u0391-u0451]|[u00A7u00A8u00B1u00B4u00D7u00F7])+";
    kanji = kanji.replace(/u/g, "\\u");
    var byte = "(?:(?![A-Z0-9 $%*+\\-./:]|" + kanji + ")(?:.|[\r\n]))+";
    exports.KANJI = new RegExp(kanji, "g");
    exports.BYTE_KANJI = new RegExp("[^A-Z0-9 $%*+\\-./:]+", "g");
    exports.BYTE = new RegExp(byte, "g");
    exports.NUMERIC = new RegExp(numeric, "g");
    exports.ALPHANUMERIC = new RegExp(alphanumeric, "g");
    var TEST_KANJI = new RegExp("^" + kanji + "$");
    var TEST_NUMERIC = new RegExp("^" + numeric + "$");
    var TEST_ALPHANUMERIC = new RegExp("^[A-Z0-9 $%*+\\-./:]+$");
    exports.testKanji = function testKanji(str) {
      return TEST_KANJI.test(str);
    };
    exports.testNumeric = function testNumeric(str) {
      return TEST_NUMERIC.test(str);
    };
    exports.testAlphanumeric = function testAlphanumeric(str) {
      return TEST_ALPHANUMERIC.test(str);
    };
  }
});

// node_modules/qrcode/lib/core/mode.js
var require_mode = __commonJS({
  "node_modules/qrcode/lib/core/mode.js"(exports) {
    init_define_import_meta_env();
    var VersionCheck = require_version_check();
    var Regex = require_regex();
    exports.NUMERIC = {
      id: "Numeric",
      bit: 1 << 0,
      ccBits: [10, 12, 14]
    };
    exports.ALPHANUMERIC = {
      id: "Alphanumeric",
      bit: 1 << 1,
      ccBits: [9, 11, 13]
    };
    exports.BYTE = {
      id: "Byte",
      bit: 1 << 2,
      ccBits: [8, 16, 16]
    };
    exports.KANJI = {
      id: "Kanji",
      bit: 1 << 3,
      ccBits: [8, 10, 12]
    };
    exports.MIXED = {
      bit: -1
    };
    exports.getCharCountIndicator = function getCharCountIndicator(mode, version) {
      if (!mode.ccBits) throw new Error("Invalid mode: " + mode);
      if (!VersionCheck.isValid(version)) {
        throw new Error("Invalid version: " + version);
      }
      if (version >= 1 && version < 10) return mode.ccBits[0];
      else if (version < 27) return mode.ccBits[1];
      return mode.ccBits[2];
    };
    exports.getBestModeForData = function getBestModeForData(dataStr) {
      if (Regex.testNumeric(dataStr)) return exports.NUMERIC;
      else if (Regex.testAlphanumeric(dataStr)) return exports.ALPHANUMERIC;
      else if (Regex.testKanji(dataStr)) return exports.KANJI;
      else return exports.BYTE;
    };
    exports.toString = function toString(mode) {
      if (mode && mode.id) return mode.id;
      throw new Error("Invalid mode");
    };
    exports.isValid = function isValid(mode) {
      return mode && mode.bit && mode.ccBits;
    };
    function fromString(string) {
      if (typeof string !== "string") {
        throw new Error("Param is not a string");
      }
      const lcStr = string.toLowerCase();
      switch (lcStr) {
        case "numeric":
          return exports.NUMERIC;
        case "alphanumeric":
          return exports.ALPHANUMERIC;
        case "kanji":
          return exports.KANJI;
        case "byte":
          return exports.BYTE;
        default:
          throw new Error("Unknown mode: " + string);
      }
    }
    exports.from = function from(value, defaultValue) {
      if (exports.isValid(value)) {
        return value;
      }
      try {
        return fromString(value);
      } catch (e) {
        return defaultValue;
      }
    };
  }
});

// node_modules/qrcode/lib/core/version.js
var require_version = __commonJS({
  "node_modules/qrcode/lib/core/version.js"(exports) {
    init_define_import_meta_env();
    var Utils = require_utils();
    var ECCode = require_error_correction_code();
    var ECLevel = require_error_correction_level();
    var Mode = require_mode();
    var VersionCheck = require_version_check();
    var G18 = 1 << 12 | 1 << 11 | 1 << 10 | 1 << 9 | 1 << 8 | 1 << 5 | 1 << 2 | 1 << 0;
    var G18_BCH = Utils.getBCHDigit(G18);
    function getBestVersionForDataLength(mode, length, errorCorrectionLevel) {
      for (let currentVersion = 1; currentVersion <= 40; currentVersion++) {
        if (length <= exports.getCapacity(currentVersion, errorCorrectionLevel, mode)) {
          return currentVersion;
        }
      }
      return void 0;
    }
    function getReservedBitsCount(mode, version) {
      return Mode.getCharCountIndicator(mode, version) + 4;
    }
    function getTotalBitsFromDataArray(segments, version) {
      let totalBits = 0;
      segments.forEach(function(data) {
        const reservedBits = getReservedBitsCount(data.mode, version);
        totalBits += reservedBits + data.getBitsLength();
      });
      return totalBits;
    }
    function getBestVersionForMixedData(segments, errorCorrectionLevel) {
      for (let currentVersion = 1; currentVersion <= 40; currentVersion++) {
        const length = getTotalBitsFromDataArray(segments, currentVersion);
        if (length <= exports.getCapacity(currentVersion, errorCorrectionLevel, Mode.MIXED)) {
          return currentVersion;
        }
      }
      return void 0;
    }
    exports.from = function from(value, defaultValue) {
      if (VersionCheck.isValid(value)) {
        return parseInt(value, 10);
      }
      return defaultValue;
    };
    exports.getCapacity = function getCapacity(version, errorCorrectionLevel, mode) {
      if (!VersionCheck.isValid(version)) {
        throw new Error("Invalid QR Code version");
      }
      if (typeof mode === "undefined") mode = Mode.BYTE;
      const totalCodewords = Utils.getSymbolTotalCodewords(version);
      const ecTotalCodewords = ECCode.getTotalCodewordsCount(version, errorCorrectionLevel);
      const dataTotalCodewordsBits = (totalCodewords - ecTotalCodewords) * 8;
      if (mode === Mode.MIXED) return dataTotalCodewordsBits;
      const usableBits = dataTotalCodewordsBits - getReservedBitsCount(mode, version);
      switch (mode) {
        case Mode.NUMERIC:
          return Math.floor(usableBits / 10 * 3);
        case Mode.ALPHANUMERIC:
          return Math.floor(usableBits / 11 * 2);
        case Mode.KANJI:
          return Math.floor(usableBits / 13);
        case Mode.BYTE:
        default:
          return Math.floor(usableBits / 8);
      }
    };
    exports.getBestVersionForData = function getBestVersionForData(data, errorCorrectionLevel) {
      let seg;
      const ecl = ECLevel.from(errorCorrectionLevel, ECLevel.M);
      if (Array.isArray(data)) {
        if (data.length > 1) {
          return getBestVersionForMixedData(data, ecl);
        }
        if (data.length === 0) {
          return 1;
        }
        seg = data[0];
      } else {
        seg = data;
      }
      return getBestVersionForDataLength(seg.mode, seg.getLength(), ecl);
    };
    exports.getEncodedBits = function getEncodedBits(version) {
      if (!VersionCheck.isValid(version) || version < 7) {
        throw new Error("Invalid QR Code version");
      }
      let d = version << 12;
      while (Utils.getBCHDigit(d) - G18_BCH >= 0) {
        d ^= G18 << Utils.getBCHDigit(d) - G18_BCH;
      }
      return version << 12 | d;
    };
  }
});

// node_modules/qrcode/lib/core/format-info.js
var require_format_info = __commonJS({
  "node_modules/qrcode/lib/core/format-info.js"(exports) {
    init_define_import_meta_env();
    var Utils = require_utils();
    var G15 = 1 << 10 | 1 << 8 | 1 << 5 | 1 << 4 | 1 << 2 | 1 << 1 | 1 << 0;
    var G15_MASK = 1 << 14 | 1 << 12 | 1 << 10 | 1 << 4 | 1 << 1;
    var G15_BCH = Utils.getBCHDigit(G15);
    exports.getEncodedBits = function getEncodedBits(errorCorrectionLevel, mask) {
      const data = errorCorrectionLevel.bit << 3 | mask;
      let d = data << 10;
      while (Utils.getBCHDigit(d) - G15_BCH >= 0) {
        d ^= G15 << Utils.getBCHDigit(d) - G15_BCH;
      }
      return (data << 10 | d) ^ G15_MASK;
    };
  }
});

// node_modules/qrcode/lib/core/numeric-data.js
var require_numeric_data = __commonJS({
  "node_modules/qrcode/lib/core/numeric-data.js"(exports, module) {
    init_define_import_meta_env();
    var Mode = require_mode();
    function NumericData(data) {
      this.mode = Mode.NUMERIC;
      this.data = data.toString();
    }
    NumericData.getBitsLength = function getBitsLength(length) {
      return 10 * Math.floor(length / 3) + (length % 3 ? length % 3 * 3 + 1 : 0);
    };
    NumericData.prototype.getLength = function getLength() {
      return this.data.length;
    };
    NumericData.prototype.getBitsLength = function getBitsLength() {
      return NumericData.getBitsLength(this.data.length);
    };
    NumericData.prototype.write = function write(bitBuffer) {
      let i, group, value;
      for (i = 0; i + 3 <= this.data.length; i += 3) {
        group = this.data.substr(i, 3);
        value = parseInt(group, 10);
        bitBuffer.put(value, 10);
      }
      const remainingNum = this.data.length - i;
      if (remainingNum > 0) {
        group = this.data.substr(i);
        value = parseInt(group, 10);
        bitBuffer.put(value, remainingNum * 3 + 1);
      }
    };
    module.exports = NumericData;
  }
});

// node_modules/qrcode/lib/core/alphanumeric-data.js
var require_alphanumeric_data = __commonJS({
  "node_modules/qrcode/lib/core/alphanumeric-data.js"(exports, module) {
    init_define_import_meta_env();
    var Mode = require_mode();
    var ALPHA_NUM_CHARS = [
      "0",
      "1",
      "2",
      "3",
      "4",
      "5",
      "6",
      "7",
      "8",
      "9",
      "A",
      "B",
      "C",
      "D",
      "E",
      "F",
      "G",
      "H",
      "I",
      "J",
      "K",
      "L",
      "M",
      "N",
      "O",
      "P",
      "Q",
      "R",
      "S",
      "T",
      "U",
      "V",
      "W",
      "X",
      "Y",
      "Z",
      " ",
      "$",
      "%",
      "*",
      "+",
      "-",
      ".",
      "/",
      ":"
    ];
    function AlphanumericData(data) {
      this.mode = Mode.ALPHANUMERIC;
      this.data = data;
    }
    AlphanumericData.getBitsLength = function getBitsLength(length) {
      return 11 * Math.floor(length / 2) + 6 * (length % 2);
    };
    AlphanumericData.prototype.getLength = function getLength() {
      return this.data.length;
    };
    AlphanumericData.prototype.getBitsLength = function getBitsLength() {
      return AlphanumericData.getBitsLength(this.data.length);
    };
    AlphanumericData.prototype.write = function write(bitBuffer) {
      let i;
      for (i = 0; i + 2 <= this.data.length; i += 2) {
        let value = ALPHA_NUM_CHARS.indexOf(this.data[i]) * 45;
        value += ALPHA_NUM_CHARS.indexOf(this.data[i + 1]);
        bitBuffer.put(value, 11);
      }
      if (this.data.length % 2) {
        bitBuffer.put(ALPHA_NUM_CHARS.indexOf(this.data[i]), 6);
      }
    };
    module.exports = AlphanumericData;
  }
});

// node_modules/qrcode/lib/core/byte-data.js
var require_byte_data = __commonJS({
  "node_modules/qrcode/lib/core/byte-data.js"(exports, module) {
    init_define_import_meta_env();
    var Mode = require_mode();
    function ByteData(data) {
      this.mode = Mode.BYTE;
      if (typeof data === "string") {
        this.data = new TextEncoder().encode(data);
      } else {
        this.data = new Uint8Array(data);
      }
    }
    ByteData.getBitsLength = function getBitsLength(length) {
      return length * 8;
    };
    ByteData.prototype.getLength = function getLength() {
      return this.data.length;
    };
    ByteData.prototype.getBitsLength = function getBitsLength() {
      return ByteData.getBitsLength(this.data.length);
    };
    ByteData.prototype.write = function(bitBuffer) {
      for (let i = 0, l = this.data.length; i < l; i++) {
        bitBuffer.put(this.data[i], 8);
      }
    };
    module.exports = ByteData;
  }
});

// node_modules/qrcode/lib/core/kanji-data.js
var require_kanji_data = __commonJS({
  "node_modules/qrcode/lib/core/kanji-data.js"(exports, module) {
    init_define_import_meta_env();
    var Mode = require_mode();
    var Utils = require_utils();
    function KanjiData(data) {
      this.mode = Mode.KANJI;
      this.data = data;
    }
    KanjiData.getBitsLength = function getBitsLength(length) {
      return length * 13;
    };
    KanjiData.prototype.getLength = function getLength() {
      return this.data.length;
    };
    KanjiData.prototype.getBitsLength = function getBitsLength() {
      return KanjiData.getBitsLength(this.data.length);
    };
    KanjiData.prototype.write = function(bitBuffer) {
      let i;
      for (i = 0; i < this.data.length; i++) {
        let value = Utils.toSJIS(this.data[i]);
        if (value >= 33088 && value <= 40956) {
          value -= 33088;
        } else if (value >= 57408 && value <= 60351) {
          value -= 49472;
        } else {
          throw new Error(
            "Invalid SJIS character: " + this.data[i] + "\nMake sure your charset is UTF-8"
          );
        }
        value = (value >>> 8 & 255) * 192 + (value & 255);
        bitBuffer.put(value, 13);
      }
    };
    module.exports = KanjiData;
  }
});

// node_modules/dijkstrajs/dijkstra.js
var require_dijkstra = __commonJS({
  "node_modules/dijkstrajs/dijkstra.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    var dijkstra = {
      single_source_shortest_paths: function(graph, s, d) {
        var predecessors = {};
        var costs = {};
        costs[s] = 0;
        var open = dijkstra.PriorityQueue.make();
        open.push(s, 0);
        var closest, u, v, cost_of_s_to_u, adjacent_nodes, cost_of_e, cost_of_s_to_u_plus_cost_of_e, cost_of_s_to_v, first_visit;
        while (!open.empty()) {
          closest = open.pop();
          u = closest.value;
          cost_of_s_to_u = closest.cost;
          adjacent_nodes = graph[u] || {};
          for (v in adjacent_nodes) {
            if (adjacent_nodes.hasOwnProperty(v)) {
              cost_of_e = adjacent_nodes[v];
              cost_of_s_to_u_plus_cost_of_e = cost_of_s_to_u + cost_of_e;
              cost_of_s_to_v = costs[v];
              first_visit = typeof costs[v] === "undefined";
              if (first_visit || cost_of_s_to_v > cost_of_s_to_u_plus_cost_of_e) {
                costs[v] = cost_of_s_to_u_plus_cost_of_e;
                open.push(v, cost_of_s_to_u_plus_cost_of_e);
                predecessors[v] = u;
              }
            }
          }
        }
        if (typeof d !== "undefined" && typeof costs[d] === "undefined") {
          var msg = ["Could not find a path from ", s, " to ", d, "."].join("");
          throw new Error(msg);
        }
        return predecessors;
      },
      extract_shortest_path_from_predecessor_list: function(predecessors, d) {
        var nodes = [];
        var u = d;
        var predecessor;
        while (u) {
          nodes.push(u);
          predecessor = predecessors[u];
          u = predecessors[u];
        }
        nodes.reverse();
        return nodes;
      },
      find_path: function(graph, s, d) {
        var predecessors = dijkstra.single_source_shortest_paths(graph, s, d);
        return dijkstra.extract_shortest_path_from_predecessor_list(
          predecessors,
          d
        );
      },
      /**
       * A very naive priority queue implementation.
       */
      PriorityQueue: {
        make: function(opts) {
          var T = dijkstra.PriorityQueue, t = {}, key;
          opts = opts || {};
          for (key in T) {
            if (T.hasOwnProperty(key)) {
              t[key] = T[key];
            }
          }
          t.queue = [];
          t.sorter = opts.sorter || T.default_sorter;
          return t;
        },
        default_sorter: function(a, b) {
          return a.cost - b.cost;
        },
        /**
         * Add a new item to the queue and ensure the highest priority element
         * is at the front of the queue.
         */
        push: function(value, cost) {
          var item = { value, cost };
          this.queue.push(item);
          this.queue.sort(this.sorter);
        },
        /**
         * Return the highest priority element in the queue.
         */
        pop: function() {
          return this.queue.shift();
        },
        empty: function() {
          return this.queue.length === 0;
        }
      }
    };
    if (typeof module !== "undefined") {
      module.exports = dijkstra;
    }
  }
});

// node_modules/qrcode/lib/core/segments.js
var require_segments = __commonJS({
  "node_modules/qrcode/lib/core/segments.js"(exports) {
    init_define_import_meta_env();
    var Mode = require_mode();
    var NumericData = require_numeric_data();
    var AlphanumericData = require_alphanumeric_data();
    var ByteData = require_byte_data();
    var KanjiData = require_kanji_data();
    var Regex = require_regex();
    var Utils = require_utils();
    var dijkstra = require_dijkstra();
    function getStringByteLength(str) {
      return unescape(encodeURIComponent(str)).length;
    }
    function getSegments(regex, mode, str) {
      const segments = [];
      let result;
      while ((result = regex.exec(str)) !== null) {
        segments.push({
          data: result[0],
          index: result.index,
          mode,
          length: result[0].length
        });
      }
      return segments;
    }
    function getSegmentsFromString(dataStr) {
      const numSegs = getSegments(Regex.NUMERIC, Mode.NUMERIC, dataStr);
      const alphaNumSegs = getSegments(Regex.ALPHANUMERIC, Mode.ALPHANUMERIC, dataStr);
      let byteSegs;
      let kanjiSegs;
      if (Utils.isKanjiModeEnabled()) {
        byteSegs = getSegments(Regex.BYTE, Mode.BYTE, dataStr);
        kanjiSegs = getSegments(Regex.KANJI, Mode.KANJI, dataStr);
      } else {
        byteSegs = getSegments(Regex.BYTE_KANJI, Mode.BYTE, dataStr);
        kanjiSegs = [];
      }
      const segs = numSegs.concat(alphaNumSegs, byteSegs, kanjiSegs);
      return segs.sort(function(s1, s2) {
        return s1.index - s2.index;
      }).map(function(obj) {
        return {
          data: obj.data,
          mode: obj.mode,
          length: obj.length
        };
      });
    }
    function getSegmentBitsLength(length, mode) {
      switch (mode) {
        case Mode.NUMERIC:
          return NumericData.getBitsLength(length);
        case Mode.ALPHANUMERIC:
          return AlphanumericData.getBitsLength(length);
        case Mode.KANJI:
          return KanjiData.getBitsLength(length);
        case Mode.BYTE:
          return ByteData.getBitsLength(length);
      }
    }
    function mergeSegments(segs) {
      return segs.reduce(function(acc, curr) {
        const prevSeg = acc.length - 1 >= 0 ? acc[acc.length - 1] : null;
        if (prevSeg && prevSeg.mode === curr.mode) {
          acc[acc.length - 1].data += curr.data;
          return acc;
        }
        acc.push(curr);
        return acc;
      }, []);
    }
    function buildNodes(segs) {
      const nodes = [];
      for (let i = 0; i < segs.length; i++) {
        const seg = segs[i];
        switch (seg.mode) {
          case Mode.NUMERIC:
            nodes.push([
              seg,
              { data: seg.data, mode: Mode.ALPHANUMERIC, length: seg.length },
              { data: seg.data, mode: Mode.BYTE, length: seg.length }
            ]);
            break;
          case Mode.ALPHANUMERIC:
            nodes.push([
              seg,
              { data: seg.data, mode: Mode.BYTE, length: seg.length }
            ]);
            break;
          case Mode.KANJI:
            nodes.push([
              seg,
              { data: seg.data, mode: Mode.BYTE, length: getStringByteLength(seg.data) }
            ]);
            break;
          case Mode.BYTE:
            nodes.push([
              { data: seg.data, mode: Mode.BYTE, length: getStringByteLength(seg.data) }
            ]);
        }
      }
      return nodes;
    }
    function buildGraph(nodes, version) {
      const table = {};
      const graph = { start: {} };
      let prevNodeIds = ["start"];
      for (let i = 0; i < nodes.length; i++) {
        const nodeGroup = nodes[i];
        const currentNodeIds = [];
        for (let j = 0; j < nodeGroup.length; j++) {
          const node = nodeGroup[j];
          const key = "" + i + j;
          currentNodeIds.push(key);
          table[key] = { node, lastCount: 0 };
          graph[key] = {};
          for (let n = 0; n < prevNodeIds.length; n++) {
            const prevNodeId = prevNodeIds[n];
            if (table[prevNodeId] && table[prevNodeId].node.mode === node.mode) {
              graph[prevNodeId][key] = getSegmentBitsLength(table[prevNodeId].lastCount + node.length, node.mode) - getSegmentBitsLength(table[prevNodeId].lastCount, node.mode);
              table[prevNodeId].lastCount += node.length;
            } else {
              if (table[prevNodeId]) table[prevNodeId].lastCount = node.length;
              graph[prevNodeId][key] = getSegmentBitsLength(node.length, node.mode) + 4 + Mode.getCharCountIndicator(node.mode, version);
            }
          }
        }
        prevNodeIds = currentNodeIds;
      }
      for (let n = 0; n < prevNodeIds.length; n++) {
        graph[prevNodeIds[n]].end = 0;
      }
      return { map: graph, table };
    }
    function buildSingleSegment(data, modesHint) {
      let mode;
      const bestMode = Mode.getBestModeForData(data);
      mode = Mode.from(modesHint, bestMode);
      if (mode !== Mode.BYTE && mode.bit < bestMode.bit) {
        throw new Error('"' + data + '" cannot be encoded with mode ' + Mode.toString(mode) + ".\n Suggested mode is: " + Mode.toString(bestMode));
      }
      if (mode === Mode.KANJI && !Utils.isKanjiModeEnabled()) {
        mode = Mode.BYTE;
      }
      switch (mode) {
        case Mode.NUMERIC:
          return new NumericData(data);
        case Mode.ALPHANUMERIC:
          return new AlphanumericData(data);
        case Mode.KANJI:
          return new KanjiData(data);
        case Mode.BYTE:
          return new ByteData(data);
      }
    }
    exports.fromArray = function fromArray(array) {
      return array.reduce(function(acc, seg) {
        if (typeof seg === "string") {
          acc.push(buildSingleSegment(seg, null));
        } else if (seg.data) {
          acc.push(buildSingleSegment(seg.data, seg.mode));
        }
        return acc;
      }, []);
    };
    exports.fromString = function fromString(data, version) {
      const segs = getSegmentsFromString(data, Utils.isKanjiModeEnabled());
      const nodes = buildNodes(segs);
      const graph = buildGraph(nodes, version);
      const path = dijkstra.find_path(graph.map, "start", "end");
      const optimizedSegs = [];
      for (let i = 1; i < path.length - 1; i++) {
        optimizedSegs.push(graph.table[path[i]].node);
      }
      return exports.fromArray(mergeSegments(optimizedSegs));
    };
    exports.rawSplit = function rawSplit(data) {
      return exports.fromArray(
        getSegmentsFromString(data, Utils.isKanjiModeEnabled())
      );
    };
  }
});

// node_modules/qrcode/lib/core/qrcode.js
var require_qrcode = __commonJS({
  "node_modules/qrcode/lib/core/qrcode.js"(exports) {
    init_define_import_meta_env();
    var Utils = require_utils();
    var ECLevel = require_error_correction_level();
    var BitBuffer = require_bit_buffer();
    var BitMatrix = require_bit_matrix();
    var AlignmentPattern = require_alignment_pattern();
    var FinderPattern = require_finder_pattern();
    var MaskPattern = require_mask_pattern();
    var ECCode = require_error_correction_code();
    var ReedSolomonEncoder = require_reed_solomon_encoder();
    var Version = require_version();
    var FormatInfo = require_format_info();
    var Mode = require_mode();
    var Segments = require_segments();
    function setupFinderPattern(matrix, version) {
      const size = matrix.size;
      const pos = FinderPattern.getPositions(version);
      for (let i = 0; i < pos.length; i++) {
        const row = pos[i][0];
        const col = pos[i][1];
        for (let r = -1; r <= 7; r++) {
          if (row + r <= -1 || size <= row + r) continue;
          for (let c = -1; c <= 7; c++) {
            if (col + c <= -1 || size <= col + c) continue;
            if (r >= 0 && r <= 6 && (c === 0 || c === 6) || c >= 0 && c <= 6 && (r === 0 || r === 6) || r >= 2 && r <= 4 && c >= 2 && c <= 4) {
              matrix.set(row + r, col + c, true, true);
            } else {
              matrix.set(row + r, col + c, false, true);
            }
          }
        }
      }
    }
    function setupTimingPattern(matrix) {
      const size = matrix.size;
      for (let r = 8; r < size - 8; r++) {
        const value = r % 2 === 0;
        matrix.set(r, 6, value, true);
        matrix.set(6, r, value, true);
      }
    }
    function setupAlignmentPattern(matrix, version) {
      const pos = AlignmentPattern.getPositions(version);
      for (let i = 0; i < pos.length; i++) {
        const row = pos[i][0];
        const col = pos[i][1];
        for (let r = -2; r <= 2; r++) {
          for (let c = -2; c <= 2; c++) {
            if (r === -2 || r === 2 || c === -2 || c === 2 || r === 0 && c === 0) {
              matrix.set(row + r, col + c, true, true);
            } else {
              matrix.set(row + r, col + c, false, true);
            }
          }
        }
      }
    }
    function setupVersionInfo(matrix, version) {
      const size = matrix.size;
      const bits = Version.getEncodedBits(version);
      let row, col, mod;
      for (let i = 0; i < 18; i++) {
        row = Math.floor(i / 3);
        col = i % 3 + size - 8 - 3;
        mod = (bits >> i & 1) === 1;
        matrix.set(row, col, mod, true);
        matrix.set(col, row, mod, true);
      }
    }
    function setupFormatInfo(matrix, errorCorrectionLevel, maskPattern) {
      const size = matrix.size;
      const bits = FormatInfo.getEncodedBits(errorCorrectionLevel, maskPattern);
      let i, mod;
      for (i = 0; i < 15; i++) {
        mod = (bits >> i & 1) === 1;
        if (i < 6) {
          matrix.set(i, 8, mod, true);
        } else if (i < 8) {
          matrix.set(i + 1, 8, mod, true);
        } else {
          matrix.set(size - 15 + i, 8, mod, true);
        }
        if (i < 8) {
          matrix.set(8, size - i - 1, mod, true);
        } else if (i < 9) {
          matrix.set(8, 15 - i - 1 + 1, mod, true);
        } else {
          matrix.set(8, 15 - i - 1, mod, true);
        }
      }
      matrix.set(size - 8, 8, 1, true);
    }
    function setupData(matrix, data) {
      const size = matrix.size;
      let inc = -1;
      let row = size - 1;
      let bitIndex = 7;
      let byteIndex = 0;
      for (let col = size - 1; col > 0; col -= 2) {
        if (col === 6) col--;
        while (true) {
          for (let c = 0; c < 2; c++) {
            if (!matrix.isReserved(row, col - c)) {
              let dark = false;
              if (byteIndex < data.length) {
                dark = (data[byteIndex] >>> bitIndex & 1) === 1;
              }
              matrix.set(row, col - c, dark);
              bitIndex--;
              if (bitIndex === -1) {
                byteIndex++;
                bitIndex = 7;
              }
            }
          }
          row += inc;
          if (row < 0 || size <= row) {
            row -= inc;
            inc = -inc;
            break;
          }
        }
      }
    }
    function createData(version, errorCorrectionLevel, segments) {
      const buffer = new BitBuffer();
      segments.forEach(function(data) {
        buffer.put(data.mode.bit, 4);
        buffer.put(data.getLength(), Mode.getCharCountIndicator(data.mode, version));
        data.write(buffer);
      });
      const totalCodewords = Utils.getSymbolTotalCodewords(version);
      const ecTotalCodewords = ECCode.getTotalCodewordsCount(version, errorCorrectionLevel);
      const dataTotalCodewordsBits = (totalCodewords - ecTotalCodewords) * 8;
      if (buffer.getLengthInBits() + 4 <= dataTotalCodewordsBits) {
        buffer.put(0, 4);
      }
      while (buffer.getLengthInBits() % 8 !== 0) {
        buffer.putBit(0);
      }
      const remainingByte = (dataTotalCodewordsBits - buffer.getLengthInBits()) / 8;
      for (let i = 0; i < remainingByte; i++) {
        buffer.put(i % 2 ? 17 : 236, 8);
      }
      return createCodewords(buffer, version, errorCorrectionLevel);
    }
    function createCodewords(bitBuffer, version, errorCorrectionLevel) {
      const totalCodewords = Utils.getSymbolTotalCodewords(version);
      const ecTotalCodewords = ECCode.getTotalCodewordsCount(version, errorCorrectionLevel);
      const dataTotalCodewords = totalCodewords - ecTotalCodewords;
      const ecTotalBlocks = ECCode.getBlocksCount(version, errorCorrectionLevel);
      const blocksInGroup2 = totalCodewords % ecTotalBlocks;
      const blocksInGroup1 = ecTotalBlocks - blocksInGroup2;
      const totalCodewordsInGroup1 = Math.floor(totalCodewords / ecTotalBlocks);
      const dataCodewordsInGroup1 = Math.floor(dataTotalCodewords / ecTotalBlocks);
      const dataCodewordsInGroup2 = dataCodewordsInGroup1 + 1;
      const ecCount = totalCodewordsInGroup1 - dataCodewordsInGroup1;
      const rs = new ReedSolomonEncoder(ecCount);
      let offset = 0;
      const dcData = new Array(ecTotalBlocks);
      const ecData = new Array(ecTotalBlocks);
      let maxDataSize = 0;
      const buffer = new Uint8Array(bitBuffer.buffer);
      for (let b = 0; b < ecTotalBlocks; b++) {
        const dataSize = b < blocksInGroup1 ? dataCodewordsInGroup1 : dataCodewordsInGroup2;
        dcData[b] = buffer.slice(offset, offset + dataSize);
        ecData[b] = rs.encode(dcData[b]);
        offset += dataSize;
        maxDataSize = Math.max(maxDataSize, dataSize);
      }
      const data = new Uint8Array(totalCodewords);
      let index = 0;
      let i, r;
      for (i = 0; i < maxDataSize; i++) {
        for (r = 0; r < ecTotalBlocks; r++) {
          if (i < dcData[r].length) {
            data[index++] = dcData[r][i];
          }
        }
      }
      for (i = 0; i < ecCount; i++) {
        for (r = 0; r < ecTotalBlocks; r++) {
          data[index++] = ecData[r][i];
        }
      }
      return data;
    }
    function createSymbol(data, version, errorCorrectionLevel, maskPattern) {
      let segments;
      if (Array.isArray(data)) {
        segments = Segments.fromArray(data);
      } else if (typeof data === "string") {
        let estimatedVersion = version;
        if (!estimatedVersion) {
          const rawSegments = Segments.rawSplit(data);
          estimatedVersion = Version.getBestVersionForData(rawSegments, errorCorrectionLevel);
        }
        segments = Segments.fromString(data, estimatedVersion || 40);
      } else {
        throw new Error("Invalid data");
      }
      const bestVersion = Version.getBestVersionForData(segments, errorCorrectionLevel);
      if (!bestVersion) {
        throw new Error("The amount of data is too big to be stored in a QR Code");
      }
      if (!version) {
        version = bestVersion;
      } else if (version < bestVersion) {
        throw new Error(
          "\nThe chosen QR Code version cannot contain this amount of data.\nMinimum version required to store current data is: " + bestVersion + ".\n"
        );
      }
      const dataBits = createData(version, errorCorrectionLevel, segments);
      const moduleCount = Utils.getSymbolSize(version);
      const modules = new BitMatrix(moduleCount);
      setupFinderPattern(modules, version);
      setupTimingPattern(modules);
      setupAlignmentPattern(modules, version);
      setupFormatInfo(modules, errorCorrectionLevel, 0);
      if (version >= 7) {
        setupVersionInfo(modules, version);
      }
      setupData(modules, dataBits);
      if (isNaN(maskPattern)) {
        maskPattern = MaskPattern.getBestMask(
          modules,
          setupFormatInfo.bind(null, modules, errorCorrectionLevel)
        );
      }
      MaskPattern.applyMask(maskPattern, modules);
      setupFormatInfo(modules, errorCorrectionLevel, maskPattern);
      return {
        modules,
        version,
        errorCorrectionLevel,
        maskPattern,
        segments
      };
    }
    exports.create = function create(data, options) {
      if (typeof data === "undefined" || data === "") {
        throw new Error("No input text");
      }
      let errorCorrectionLevel = ECLevel.M;
      let version;
      let mask;
      if (typeof options !== "undefined") {
        errorCorrectionLevel = ECLevel.from(options.errorCorrectionLevel, ECLevel.M);
        version = Version.from(options.version);
        mask = MaskPattern.from(options.maskPattern);
        if (options.toSJISFunc) {
          Utils.setToSJISFunction(options.toSJISFunc);
        }
      }
      return createSymbol(data, version, errorCorrectionLevel, mask);
    };
  }
});

// node_modules/pngjs/lib/chunkstream.js
var require_chunkstream = __commonJS({
  "node_modules/pngjs/lib/chunkstream.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    var util = __require("util");
    var Stream = __require("stream");
    var ChunkStream = module.exports = function() {
      Stream.call(this);
      this._buffers = [];
      this._buffered = 0;
      this._reads = [];
      this._paused = false;
      this._encoding = "utf8";
      this.writable = true;
    };
    util.inherits(ChunkStream, Stream);
    ChunkStream.prototype.read = function(length, callback) {
      this._reads.push({
        length: Math.abs(length),
        // if length < 0 then at most this length
        allowLess: length < 0,
        func: callback
      });
      process.nextTick(
        function() {
          this._process();
          if (this._paused && this._reads && this._reads.length > 0) {
            this._paused = false;
            this.emit("drain");
          }
        }.bind(this)
      );
    };
    ChunkStream.prototype.write = function(data, encoding) {
      if (!this.writable) {
        this.emit("error", new Error("Stream not writable"));
        return false;
      }
      let dataBuffer;
      if (Buffer.isBuffer(data)) {
        dataBuffer = data;
      } else {
        dataBuffer = Buffer.from(data, encoding || this._encoding);
      }
      this._buffers.push(dataBuffer);
      this._buffered += dataBuffer.length;
      this._process();
      if (this._reads && this._reads.length === 0) {
        this._paused = true;
      }
      return this.writable && !this._paused;
    };
    ChunkStream.prototype.end = function(data, encoding) {
      if (data) {
        this.write(data, encoding);
      }
      this.writable = false;
      if (!this._buffers) {
        return;
      }
      if (this._buffers.length === 0) {
        this._end();
      } else {
        this._buffers.push(null);
        this._process();
      }
    };
    ChunkStream.prototype.destroySoon = ChunkStream.prototype.end;
    ChunkStream.prototype._end = function() {
      if (this._reads.length > 0) {
        this.emit("error", new Error("Unexpected end of input"));
      }
      this.destroy();
    };
    ChunkStream.prototype.destroy = function() {
      if (!this._buffers) {
        return;
      }
      this.writable = false;
      this._reads = null;
      this._buffers = null;
      this.emit("close");
    };
    ChunkStream.prototype._processReadAllowingLess = function(read) {
      this._reads.shift();
      let smallerBuf = this._buffers[0];
      if (smallerBuf.length > read.length) {
        this._buffered -= read.length;
        this._buffers[0] = smallerBuf.slice(read.length);
        read.func.call(this, smallerBuf.slice(0, read.length));
      } else {
        this._buffered -= smallerBuf.length;
        this._buffers.shift();
        read.func.call(this, smallerBuf);
      }
    };
    ChunkStream.prototype._processRead = function(read) {
      this._reads.shift();
      let pos = 0;
      let count = 0;
      let data = Buffer.alloc(read.length);
      while (pos < read.length) {
        let buf = this._buffers[count++];
        let len = Math.min(buf.length, read.length - pos);
        buf.copy(data, pos, 0, len);
        pos += len;
        if (len !== buf.length) {
          this._buffers[--count] = buf.slice(len);
        }
      }
      if (count > 0) {
        this._buffers.splice(0, count);
      }
      this._buffered -= read.length;
      read.func.call(this, data);
    };
    ChunkStream.prototype._process = function() {
      try {
        while (this._buffered > 0 && this._reads && this._reads.length > 0) {
          let read = this._reads[0];
          if (read.allowLess) {
            this._processReadAllowingLess(read);
          } else if (this._buffered >= read.length) {
            this._processRead(read);
          } else {
            break;
          }
        }
        if (this._buffers && !this.writable) {
          this._end();
        }
      } catch (ex) {
        this.emit("error", ex);
      }
    };
  }
});

// node_modules/pngjs/lib/interlace.js
var require_interlace = __commonJS({
  "node_modules/pngjs/lib/interlace.js"(exports) {
    "use strict";
    init_define_import_meta_env();
    var imagePasses = [
      {
        // pass 1 - 1px
        x: [0],
        y: [0]
      },
      {
        // pass 2 - 1px
        x: [4],
        y: [0]
      },
      {
        // pass 3 - 2px
        x: [0, 4],
        y: [4]
      },
      {
        // pass 4 - 4px
        x: [2, 6],
        y: [0, 4]
      },
      {
        // pass 5 - 8px
        x: [0, 2, 4, 6],
        y: [2, 6]
      },
      {
        // pass 6 - 16px
        x: [1, 3, 5, 7],
        y: [0, 2, 4, 6]
      },
      {
        // pass 7 - 32px
        x: [0, 1, 2, 3, 4, 5, 6, 7],
        y: [1, 3, 5, 7]
      }
    ];
    exports.getImagePasses = function(width, height) {
      let images = [];
      let xLeftOver = width % 8;
      let yLeftOver = height % 8;
      let xRepeats = (width - xLeftOver) / 8;
      let yRepeats = (height - yLeftOver) / 8;
      for (let i = 0; i < imagePasses.length; i++) {
        let pass = imagePasses[i];
        let passWidth = xRepeats * pass.x.length;
        let passHeight = yRepeats * pass.y.length;
        for (let j = 0; j < pass.x.length; j++) {
          if (pass.x[j] < xLeftOver) {
            passWidth++;
          } else {
            break;
          }
        }
        for (let j = 0; j < pass.y.length; j++) {
          if (pass.y[j] < yLeftOver) {
            passHeight++;
          } else {
            break;
          }
        }
        if (passWidth > 0 && passHeight > 0) {
          images.push({ width: passWidth, height: passHeight, index: i });
        }
      }
      return images;
    };
    exports.getInterlaceIterator = function(width) {
      return function(x, y, pass) {
        let outerXLeftOver = x % imagePasses[pass].x.length;
        let outerX = (x - outerXLeftOver) / imagePasses[pass].x.length * 8 + imagePasses[pass].x[outerXLeftOver];
        let outerYLeftOver = y % imagePasses[pass].y.length;
        let outerY = (y - outerYLeftOver) / imagePasses[pass].y.length * 8 + imagePasses[pass].y[outerYLeftOver];
        return outerX * 4 + outerY * width * 4;
      };
    };
  }
});

// node_modules/pngjs/lib/paeth-predictor.js
var require_paeth_predictor = __commonJS({
  "node_modules/pngjs/lib/paeth-predictor.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    module.exports = function paethPredictor(left, above, upLeft) {
      let paeth = left + above - upLeft;
      let pLeft = Math.abs(paeth - left);
      let pAbove = Math.abs(paeth - above);
      let pUpLeft = Math.abs(paeth - upLeft);
      if (pLeft <= pAbove && pLeft <= pUpLeft) {
        return left;
      }
      if (pAbove <= pUpLeft) {
        return above;
      }
      return upLeft;
    };
  }
});

// node_modules/pngjs/lib/filter-parse.js
var require_filter_parse = __commonJS({
  "node_modules/pngjs/lib/filter-parse.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    var interlaceUtils = require_interlace();
    var paethPredictor = require_paeth_predictor();
    function getByteWidth(width, bpp, depth) {
      let byteWidth = width * bpp;
      if (depth !== 8) {
        byteWidth = Math.ceil(byteWidth / (8 / depth));
      }
      return byteWidth;
    }
    var Filter = module.exports = function(bitmapInfo, dependencies) {
      let width = bitmapInfo.width;
      let height = bitmapInfo.height;
      let interlace = bitmapInfo.interlace;
      let bpp = bitmapInfo.bpp;
      let depth = bitmapInfo.depth;
      this.read = dependencies.read;
      this.write = dependencies.write;
      this.complete = dependencies.complete;
      this._imageIndex = 0;
      this._images = [];
      if (interlace) {
        let passes = interlaceUtils.getImagePasses(width, height);
        for (let i = 0; i < passes.length; i++) {
          this._images.push({
            byteWidth: getByteWidth(passes[i].width, bpp, depth),
            height: passes[i].height,
            lineIndex: 0
          });
        }
      } else {
        this._images.push({
          byteWidth: getByteWidth(width, bpp, depth),
          height,
          lineIndex: 0
        });
      }
      if (depth === 8) {
        this._xComparison = bpp;
      } else if (depth === 16) {
        this._xComparison = bpp * 2;
      } else {
        this._xComparison = 1;
      }
    };
    Filter.prototype.start = function() {
      this.read(
        this._images[this._imageIndex].byteWidth + 1,
        this._reverseFilterLine.bind(this)
      );
    };
    Filter.prototype._unFilterType1 = function(rawData, unfilteredLine, byteWidth) {
      let xComparison = this._xComparison;
      let xBiggerThan = xComparison - 1;
      for (let x = 0; x < byteWidth; x++) {
        let rawByte = rawData[1 + x];
        let f1Left = x > xBiggerThan ? unfilteredLine[x - xComparison] : 0;
        unfilteredLine[x] = rawByte + f1Left;
      }
    };
    Filter.prototype._unFilterType2 = function(rawData, unfilteredLine, byteWidth) {
      let lastLine = this._lastLine;
      for (let x = 0; x < byteWidth; x++) {
        let rawByte = rawData[1 + x];
        let f2Up = lastLine ? lastLine[x] : 0;
        unfilteredLine[x] = rawByte + f2Up;
      }
    };
    Filter.prototype._unFilterType3 = function(rawData, unfilteredLine, byteWidth) {
      let xComparison = this._xComparison;
      let xBiggerThan = xComparison - 1;
      let lastLine = this._lastLine;
      for (let x = 0; x < byteWidth; x++) {
        let rawByte = rawData[1 + x];
        let f3Up = lastLine ? lastLine[x] : 0;
        let f3Left = x > xBiggerThan ? unfilteredLine[x - xComparison] : 0;
        let f3Add = Math.floor((f3Left + f3Up) / 2);
        unfilteredLine[x] = rawByte + f3Add;
      }
    };
    Filter.prototype._unFilterType4 = function(rawData, unfilteredLine, byteWidth) {
      let xComparison = this._xComparison;
      let xBiggerThan = xComparison - 1;
      let lastLine = this._lastLine;
      for (let x = 0; x < byteWidth; x++) {
        let rawByte = rawData[1 + x];
        let f4Up = lastLine ? lastLine[x] : 0;
        let f4Left = x > xBiggerThan ? unfilteredLine[x - xComparison] : 0;
        let f4UpLeft = x > xBiggerThan && lastLine ? lastLine[x - xComparison] : 0;
        let f4Add = paethPredictor(f4Left, f4Up, f4UpLeft);
        unfilteredLine[x] = rawByte + f4Add;
      }
    };
    Filter.prototype._reverseFilterLine = function(rawData) {
      let filter = rawData[0];
      let unfilteredLine;
      let currentImage = this._images[this._imageIndex];
      let byteWidth = currentImage.byteWidth;
      if (filter === 0) {
        unfilteredLine = rawData.slice(1, byteWidth + 1);
      } else {
        unfilteredLine = Buffer.alloc(byteWidth);
        switch (filter) {
          case 1:
            this._unFilterType1(rawData, unfilteredLine, byteWidth);
            break;
          case 2:
            this._unFilterType2(rawData, unfilteredLine, byteWidth);
            break;
          case 3:
            this._unFilterType3(rawData, unfilteredLine, byteWidth);
            break;
          case 4:
            this._unFilterType4(rawData, unfilteredLine, byteWidth);
            break;
          default:
            throw new Error("Unrecognised filter type - " + filter);
        }
      }
      this.write(unfilteredLine);
      currentImage.lineIndex++;
      if (currentImage.lineIndex >= currentImage.height) {
        this._lastLine = null;
        this._imageIndex++;
        currentImage = this._images[this._imageIndex];
      } else {
        this._lastLine = unfilteredLine;
      }
      if (currentImage) {
        this.read(currentImage.byteWidth + 1, this._reverseFilterLine.bind(this));
      } else {
        this._lastLine = null;
        this.complete();
      }
    };
  }
});

// node_modules/pngjs/lib/filter-parse-async.js
var require_filter_parse_async = __commonJS({
  "node_modules/pngjs/lib/filter-parse-async.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    var util = __require("util");
    var ChunkStream = require_chunkstream();
    var Filter = require_filter_parse();
    var FilterAsync = module.exports = function(bitmapInfo) {
      ChunkStream.call(this);
      let buffers = [];
      let that = this;
      this._filter = new Filter(bitmapInfo, {
        read: this.read.bind(this),
        write: function(buffer) {
          buffers.push(buffer);
        },
        complete: function() {
          that.emit("complete", Buffer.concat(buffers));
        }
      });
      this._filter.start();
    };
    util.inherits(FilterAsync, ChunkStream);
  }
});

// node_modules/pngjs/lib/constants.js
var require_constants = __commonJS({
  "node_modules/pngjs/lib/constants.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    module.exports = {
      PNG_SIGNATURE: [137, 80, 78, 71, 13, 10, 26, 10],
      TYPE_IHDR: 1229472850,
      TYPE_IEND: 1229278788,
      TYPE_IDAT: 1229209940,
      TYPE_PLTE: 1347179589,
      TYPE_tRNS: 1951551059,
      // eslint-disable-line camelcase
      TYPE_gAMA: 1732332865,
      // eslint-disable-line camelcase
      // color-type bits
      COLORTYPE_GRAYSCALE: 0,
      COLORTYPE_PALETTE: 1,
      COLORTYPE_COLOR: 2,
      COLORTYPE_ALPHA: 4,
      // e.g. grayscale and alpha
      // color-type combinations
      COLORTYPE_PALETTE_COLOR: 3,
      COLORTYPE_COLOR_ALPHA: 6,
      COLORTYPE_TO_BPP_MAP: {
        0: 1,
        2: 3,
        3: 1,
        4: 2,
        6: 4
      },
      GAMMA_DIVISION: 1e5
    };
  }
});

// node_modules/pngjs/lib/crc.js
var require_crc = __commonJS({
  "node_modules/pngjs/lib/crc.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    var crcTable = [];
    (function() {
      for (let i = 0; i < 256; i++) {
        let currentCrc = i;
        for (let j = 0; j < 8; j++) {
          if (currentCrc & 1) {
            currentCrc = 3988292384 ^ currentCrc >>> 1;
          } else {
            currentCrc = currentCrc >>> 1;
          }
        }
        crcTable[i] = currentCrc;
      }
    })();
    var CrcCalculator = module.exports = function() {
      this._crc = -1;
    };
    CrcCalculator.prototype.write = function(data) {
      for (let i = 0; i < data.length; i++) {
        this._crc = crcTable[(this._crc ^ data[i]) & 255] ^ this._crc >>> 8;
      }
      return true;
    };
    CrcCalculator.prototype.crc32 = function() {
      return this._crc ^ -1;
    };
    CrcCalculator.crc32 = function(buf) {
      let crc = -1;
      for (let i = 0; i < buf.length; i++) {
        crc = crcTable[(crc ^ buf[i]) & 255] ^ crc >>> 8;
      }
      return crc ^ -1;
    };
  }
});

// node_modules/pngjs/lib/parser.js
var require_parser = __commonJS({
  "node_modules/pngjs/lib/parser.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    var constants = require_constants();
    var CrcCalculator = require_crc();
    var Parser = module.exports = function(options, dependencies) {
      this._options = options;
      options.checkCRC = options.checkCRC !== false;
      this._hasIHDR = false;
      this._hasIEND = false;
      this._emittedHeadersFinished = false;
      this._palette = [];
      this._colorType = 0;
      this._chunks = {};
      this._chunks[constants.TYPE_IHDR] = this._handleIHDR.bind(this);
      this._chunks[constants.TYPE_IEND] = this._handleIEND.bind(this);
      this._chunks[constants.TYPE_IDAT] = this._handleIDAT.bind(this);
      this._chunks[constants.TYPE_PLTE] = this._handlePLTE.bind(this);
      this._chunks[constants.TYPE_tRNS] = this._handleTRNS.bind(this);
      this._chunks[constants.TYPE_gAMA] = this._handleGAMA.bind(this);
      this.read = dependencies.read;
      this.error = dependencies.error;
      this.metadata = dependencies.metadata;
      this.gamma = dependencies.gamma;
      this.transColor = dependencies.transColor;
      this.palette = dependencies.palette;
      this.parsed = dependencies.parsed;
      this.inflateData = dependencies.inflateData;
      this.finished = dependencies.finished;
      this.simpleTransparency = dependencies.simpleTransparency;
      this.headersFinished = dependencies.headersFinished || function() {
      };
    };
    Parser.prototype.start = function() {
      this.read(constants.PNG_SIGNATURE.length, this._parseSignature.bind(this));
    };
    Parser.prototype._parseSignature = function(data) {
      let signature = constants.PNG_SIGNATURE;
      for (let i = 0; i < signature.length; i++) {
        if (data[i] !== signature[i]) {
          this.error(new Error("Invalid file signature"));
          return;
        }
      }
      this.read(8, this._parseChunkBegin.bind(this));
    };
    Parser.prototype._parseChunkBegin = function(data) {
      let length = data.readUInt32BE(0);
      let type = data.readUInt32BE(4);
      let name = "";
      for (let i = 4; i < 8; i++) {
        name += String.fromCharCode(data[i]);
      }
      let ancillary = Boolean(data[4] & 32);
      if (!this._hasIHDR && type !== constants.TYPE_IHDR) {
        this.error(new Error("Expected IHDR on beggining"));
        return;
      }
      this._crc = new CrcCalculator();
      this._crc.write(Buffer.from(name));
      if (this._chunks[type]) {
        return this._chunks[type](length);
      }
      if (!ancillary) {
        this.error(new Error("Unsupported critical chunk type " + name));
        return;
      }
      this.read(length + 4, this._skipChunk.bind(this));
    };
    Parser.prototype._skipChunk = function() {
      this.read(8, this._parseChunkBegin.bind(this));
    };
    Parser.prototype._handleChunkEnd = function() {
      this.read(4, this._parseChunkEnd.bind(this));
    };
    Parser.prototype._parseChunkEnd = function(data) {
      let fileCrc = data.readInt32BE(0);
      let calcCrc = this._crc.crc32();
      if (this._options.checkCRC && calcCrc !== fileCrc) {
        this.error(new Error("Crc error - " + fileCrc + " - " + calcCrc));
        return;
      }
      if (!this._hasIEND) {
        this.read(8, this._parseChunkBegin.bind(this));
      }
    };
    Parser.prototype._handleIHDR = function(length) {
      this.read(length, this._parseIHDR.bind(this));
    };
    Parser.prototype._parseIHDR = function(data) {
      this._crc.write(data);
      let width = data.readUInt32BE(0);
      let height = data.readUInt32BE(4);
      let depth = data[8];
      let colorType = data[9];
      let compr = data[10];
      let filter = data[11];
      let interlace = data[12];
      if (depth !== 8 && depth !== 4 && depth !== 2 && depth !== 1 && depth !== 16) {
        this.error(new Error("Unsupported bit depth " + depth));
        return;
      }
      if (!(colorType in constants.COLORTYPE_TO_BPP_MAP)) {
        this.error(new Error("Unsupported color type"));
        return;
      }
      if (compr !== 0) {
        this.error(new Error("Unsupported compression method"));
        return;
      }
      if (filter !== 0) {
        this.error(new Error("Unsupported filter method"));
        return;
      }
      if (interlace !== 0 && interlace !== 1) {
        this.error(new Error("Unsupported interlace method"));
        return;
      }
      this._colorType = colorType;
      let bpp = constants.COLORTYPE_TO_BPP_MAP[this._colorType];
      this._hasIHDR = true;
      this.metadata({
        width,
        height,
        depth,
        interlace: Boolean(interlace),
        palette: Boolean(colorType & constants.COLORTYPE_PALETTE),
        color: Boolean(colorType & constants.COLORTYPE_COLOR),
        alpha: Boolean(colorType & constants.COLORTYPE_ALPHA),
        bpp,
        colorType
      });
      this._handleChunkEnd();
    };
    Parser.prototype._handlePLTE = function(length) {
      this.read(length, this._parsePLTE.bind(this));
    };
    Parser.prototype._parsePLTE = function(data) {
      this._crc.write(data);
      let entries = Math.floor(data.length / 3);
      for (let i = 0; i < entries; i++) {
        this._palette.push([data[i * 3], data[i * 3 + 1], data[i * 3 + 2], 255]);
      }
      this.palette(this._palette);
      this._handleChunkEnd();
    };
    Parser.prototype._handleTRNS = function(length) {
      this.simpleTransparency();
      this.read(length, this._parseTRNS.bind(this));
    };
    Parser.prototype._parseTRNS = function(data) {
      this._crc.write(data);
      if (this._colorType === constants.COLORTYPE_PALETTE_COLOR) {
        if (this._palette.length === 0) {
          this.error(new Error("Transparency chunk must be after palette"));
          return;
        }
        if (data.length > this._palette.length) {
          this.error(new Error("More transparent colors than palette size"));
          return;
        }
        for (let i = 0; i < data.length; i++) {
          this._palette[i][3] = data[i];
        }
        this.palette(this._palette);
      }
      if (this._colorType === constants.COLORTYPE_GRAYSCALE) {
        this.transColor([data.readUInt16BE(0)]);
      }
      if (this._colorType === constants.COLORTYPE_COLOR) {
        this.transColor([
          data.readUInt16BE(0),
          data.readUInt16BE(2),
          data.readUInt16BE(4)
        ]);
      }
      this._handleChunkEnd();
    };
    Parser.prototype._handleGAMA = function(length) {
      this.read(length, this._parseGAMA.bind(this));
    };
    Parser.prototype._parseGAMA = function(data) {
      this._crc.write(data);
      this.gamma(data.readUInt32BE(0) / constants.GAMMA_DIVISION);
      this._handleChunkEnd();
    };
    Parser.prototype._handleIDAT = function(length) {
      if (!this._emittedHeadersFinished) {
        this._emittedHeadersFinished = true;
        this.headersFinished();
      }
      this.read(-length, this._parseIDAT.bind(this, length));
    };
    Parser.prototype._parseIDAT = function(length, data) {
      this._crc.write(data);
      if (this._colorType === constants.COLORTYPE_PALETTE_COLOR && this._palette.length === 0) {
        throw new Error("Expected palette not found");
      }
      this.inflateData(data);
      let leftOverLength = length - data.length;
      if (leftOverLength > 0) {
        this._handleIDAT(leftOverLength);
      } else {
        this._handleChunkEnd();
      }
    };
    Parser.prototype._handleIEND = function(length) {
      this.read(length, this._parseIEND.bind(this));
    };
    Parser.prototype._parseIEND = function(data) {
      this._crc.write(data);
      this._hasIEND = true;
      this._handleChunkEnd();
      if (this.finished) {
        this.finished();
      }
    };
  }
});

// node_modules/pngjs/lib/bitmapper.js
var require_bitmapper = __commonJS({
  "node_modules/pngjs/lib/bitmapper.js"(exports) {
    "use strict";
    init_define_import_meta_env();
    var interlaceUtils = require_interlace();
    var pixelBppMapper = [
      // 0 - dummy entry
      function() {
      },
      // 1 - L
      // 0: 0, 1: 0, 2: 0, 3: 0xff
      function(pxData, data, pxPos, rawPos) {
        if (rawPos === data.length) {
          throw new Error("Ran out of data");
        }
        let pixel = data[rawPos];
        pxData[pxPos] = pixel;
        pxData[pxPos + 1] = pixel;
        pxData[pxPos + 2] = pixel;
        pxData[pxPos + 3] = 255;
      },
      // 2 - LA
      // 0: 0, 1: 0, 2: 0, 3: 1
      function(pxData, data, pxPos, rawPos) {
        if (rawPos + 1 >= data.length) {
          throw new Error("Ran out of data");
        }
        let pixel = data[rawPos];
        pxData[pxPos] = pixel;
        pxData[pxPos + 1] = pixel;
        pxData[pxPos + 2] = pixel;
        pxData[pxPos + 3] = data[rawPos + 1];
      },
      // 3 - RGB
      // 0: 0, 1: 1, 2: 2, 3: 0xff
      function(pxData, data, pxPos, rawPos) {
        if (rawPos + 2 >= data.length) {
          throw new Error("Ran out of data");
        }
        pxData[pxPos] = data[rawPos];
        pxData[pxPos + 1] = data[rawPos + 1];
        pxData[pxPos + 2] = data[rawPos + 2];
        pxData[pxPos + 3] = 255;
      },
      // 4 - RGBA
      // 0: 0, 1: 1, 2: 2, 3: 3
      function(pxData, data, pxPos, rawPos) {
        if (rawPos + 3 >= data.length) {
          throw new Error("Ran out of data");
        }
        pxData[pxPos] = data[rawPos];
        pxData[pxPos + 1] = data[rawPos + 1];
        pxData[pxPos + 2] = data[rawPos + 2];
        pxData[pxPos + 3] = data[rawPos + 3];
      }
    ];
    var pixelBppCustomMapper = [
      // 0 - dummy entry
      function() {
      },
      // 1 - L
      // 0: 0, 1: 0, 2: 0, 3: 0xff
      function(pxData, pixelData, pxPos, maxBit) {
        let pixel = pixelData[0];
        pxData[pxPos] = pixel;
        pxData[pxPos + 1] = pixel;
        pxData[pxPos + 2] = pixel;
        pxData[pxPos + 3] = maxBit;
      },
      // 2 - LA
      // 0: 0, 1: 0, 2: 0, 3: 1
      function(pxData, pixelData, pxPos) {
        let pixel = pixelData[0];
        pxData[pxPos] = pixel;
        pxData[pxPos + 1] = pixel;
        pxData[pxPos + 2] = pixel;
        pxData[pxPos + 3] = pixelData[1];
      },
      // 3 - RGB
      // 0: 0, 1: 1, 2: 2, 3: 0xff
      function(pxData, pixelData, pxPos, maxBit) {
        pxData[pxPos] = pixelData[0];
        pxData[pxPos + 1] = pixelData[1];
        pxData[pxPos + 2] = pixelData[2];
        pxData[pxPos + 3] = maxBit;
      },
      // 4 - RGBA
      // 0: 0, 1: 1, 2: 2, 3: 3
      function(pxData, pixelData, pxPos) {
        pxData[pxPos] = pixelData[0];
        pxData[pxPos + 1] = pixelData[1];
        pxData[pxPos + 2] = pixelData[2];
        pxData[pxPos + 3] = pixelData[3];
      }
    ];
    function bitRetriever(data, depth) {
      let leftOver = [];
      let i = 0;
      function split() {
        if (i === data.length) {
          throw new Error("Ran out of data");
        }
        let byte = data[i];
        i++;
        let byte8, byte7, byte6, byte5, byte4, byte3, byte2, byte1;
        switch (depth) {
          default:
            throw new Error("unrecognised depth");
          case 16:
            byte2 = data[i];
            i++;
            leftOver.push((byte << 8) + byte2);
            break;
          case 4:
            byte2 = byte & 15;
            byte1 = byte >> 4;
            leftOver.push(byte1, byte2);
            break;
          case 2:
            byte4 = byte & 3;
            byte3 = byte >> 2 & 3;
            byte2 = byte >> 4 & 3;
            byte1 = byte >> 6 & 3;
            leftOver.push(byte1, byte2, byte3, byte4);
            break;
          case 1:
            byte8 = byte & 1;
            byte7 = byte >> 1 & 1;
            byte6 = byte >> 2 & 1;
            byte5 = byte >> 3 & 1;
            byte4 = byte >> 4 & 1;
            byte3 = byte >> 5 & 1;
            byte2 = byte >> 6 & 1;
            byte1 = byte >> 7 & 1;
            leftOver.push(byte1, byte2, byte3, byte4, byte5, byte6, byte7, byte8);
            break;
        }
      }
      return {
        get: function(count) {
          while (leftOver.length < count) {
            split();
          }
          let returner = leftOver.slice(0, count);
          leftOver = leftOver.slice(count);
          return returner;
        },
        resetAfterLine: function() {
          leftOver.length = 0;
        },
        end: function() {
          if (i !== data.length) {
            throw new Error("extra data found");
          }
        }
      };
    }
    function mapImage8Bit(image, pxData, getPxPos, bpp, data, rawPos) {
      let imageWidth = image.width;
      let imageHeight = image.height;
      let imagePass = image.index;
      for (let y = 0; y < imageHeight; y++) {
        for (let x = 0; x < imageWidth; x++) {
          let pxPos = getPxPos(x, y, imagePass);
          pixelBppMapper[bpp](pxData, data, pxPos, rawPos);
          rawPos += bpp;
        }
      }
      return rawPos;
    }
    function mapImageCustomBit(image, pxData, getPxPos, bpp, bits, maxBit) {
      let imageWidth = image.width;
      let imageHeight = image.height;
      let imagePass = image.index;
      for (let y = 0; y < imageHeight; y++) {
        for (let x = 0; x < imageWidth; x++) {
          let pixelData = bits.get(bpp);
          let pxPos = getPxPos(x, y, imagePass);
          pixelBppCustomMapper[bpp](pxData, pixelData, pxPos, maxBit);
        }
        bits.resetAfterLine();
      }
    }
    exports.dataToBitMap = function(data, bitmapInfo) {
      let width = bitmapInfo.width;
      let height = bitmapInfo.height;
      let depth = bitmapInfo.depth;
      let bpp = bitmapInfo.bpp;
      let interlace = bitmapInfo.interlace;
      let bits;
      if (depth !== 8) {
        bits = bitRetriever(data, depth);
      }
      let pxData;
      if (depth <= 8) {
        pxData = Buffer.alloc(width * height * 4);
      } else {
        pxData = new Uint16Array(width * height * 4);
      }
      let maxBit = Math.pow(2, depth) - 1;
      let rawPos = 0;
      let images;
      let getPxPos;
      if (interlace) {
        images = interlaceUtils.getImagePasses(width, height);
        getPxPos = interlaceUtils.getInterlaceIterator(width, height);
      } else {
        let nonInterlacedPxPos = 0;
        getPxPos = function() {
          let returner = nonInterlacedPxPos;
          nonInterlacedPxPos += 4;
          return returner;
        };
        images = [{ width, height }];
      }
      for (let imageIndex = 0; imageIndex < images.length; imageIndex++) {
        if (depth === 8) {
          rawPos = mapImage8Bit(
            images[imageIndex],
            pxData,
            getPxPos,
            bpp,
            data,
            rawPos
          );
        } else {
          mapImageCustomBit(
            images[imageIndex],
            pxData,
            getPxPos,
            bpp,
            bits,
            maxBit
          );
        }
      }
      if (depth === 8) {
        if (rawPos !== data.length) {
          throw new Error("extra data found");
        }
      } else {
        bits.end();
      }
      return pxData;
    };
  }
});

// node_modules/pngjs/lib/format-normaliser.js
var require_format_normaliser = __commonJS({
  "node_modules/pngjs/lib/format-normaliser.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    function dePalette(indata, outdata, width, height, palette) {
      let pxPos = 0;
      for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
          let color = palette[indata[pxPos]];
          if (!color) {
            throw new Error("index " + indata[pxPos] + " not in palette");
          }
          for (let i = 0; i < 4; i++) {
            outdata[pxPos + i] = color[i];
          }
          pxPos += 4;
        }
      }
    }
    function replaceTransparentColor(indata, outdata, width, height, transColor) {
      let pxPos = 0;
      for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
          let makeTrans = false;
          if (transColor.length === 1) {
            if (transColor[0] === indata[pxPos]) {
              makeTrans = true;
            }
          } else if (transColor[0] === indata[pxPos] && transColor[1] === indata[pxPos + 1] && transColor[2] === indata[pxPos + 2]) {
            makeTrans = true;
          }
          if (makeTrans) {
            for (let i = 0; i < 4; i++) {
              outdata[pxPos + i] = 0;
            }
          }
          pxPos += 4;
        }
      }
    }
    function scaleDepth(indata, outdata, width, height, depth) {
      let maxOutSample = 255;
      let maxInSample = Math.pow(2, depth) - 1;
      let pxPos = 0;
      for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
          for (let i = 0; i < 4; i++) {
            outdata[pxPos + i] = Math.floor(
              indata[pxPos + i] * maxOutSample / maxInSample + 0.5
            );
          }
          pxPos += 4;
        }
      }
    }
    module.exports = function(indata, imageData) {
      let depth = imageData.depth;
      let width = imageData.width;
      let height = imageData.height;
      let colorType = imageData.colorType;
      let transColor = imageData.transColor;
      let palette = imageData.palette;
      let outdata = indata;
      if (colorType === 3) {
        dePalette(indata, outdata, width, height, palette);
      } else {
        if (transColor) {
          replaceTransparentColor(indata, outdata, width, height, transColor);
        }
        if (depth !== 8) {
          if (depth === 16) {
            outdata = Buffer.alloc(width * height * 4);
          }
          scaleDepth(indata, outdata, width, height, depth);
        }
      }
      return outdata;
    };
  }
});

// node_modules/pngjs/lib/parser-async.js
var require_parser_async = __commonJS({
  "node_modules/pngjs/lib/parser-async.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    var util = __require("util");
    var zlib = __require("zlib");
    var ChunkStream = require_chunkstream();
    var FilterAsync = require_filter_parse_async();
    var Parser = require_parser();
    var bitmapper = require_bitmapper();
    var formatNormaliser = require_format_normaliser();
    var ParserAsync = module.exports = function(options) {
      ChunkStream.call(this);
      this._parser = new Parser(options, {
        read: this.read.bind(this),
        error: this._handleError.bind(this),
        metadata: this._handleMetaData.bind(this),
        gamma: this.emit.bind(this, "gamma"),
        palette: this._handlePalette.bind(this),
        transColor: this._handleTransColor.bind(this),
        finished: this._finished.bind(this),
        inflateData: this._inflateData.bind(this),
        simpleTransparency: this._simpleTransparency.bind(this),
        headersFinished: this._headersFinished.bind(this)
      });
      this._options = options;
      this.writable = true;
      this._parser.start();
    };
    util.inherits(ParserAsync, ChunkStream);
    ParserAsync.prototype._handleError = function(err) {
      this.emit("error", err);
      this.writable = false;
      this.destroy();
      if (this._inflate && this._inflate.destroy) {
        this._inflate.destroy();
      }
      if (this._filter) {
        this._filter.destroy();
        this._filter.on("error", function() {
        });
      }
      this.errord = true;
    };
    ParserAsync.prototype._inflateData = function(data) {
      if (!this._inflate) {
        if (this._bitmapInfo.interlace) {
          this._inflate = zlib.createInflate();
          this._inflate.on("error", this.emit.bind(this, "error"));
          this._filter.on("complete", this._complete.bind(this));
          this._inflate.pipe(this._filter);
        } else {
          let rowSize = (this._bitmapInfo.width * this._bitmapInfo.bpp * this._bitmapInfo.depth + 7 >> 3) + 1;
          let imageSize = rowSize * this._bitmapInfo.height;
          let chunkSize = Math.max(imageSize, zlib.Z_MIN_CHUNK);
          this._inflate = zlib.createInflate({ chunkSize });
          let leftToInflate = imageSize;
          let emitError = this.emit.bind(this, "error");
          this._inflate.on("error", function(err) {
            if (!leftToInflate) {
              return;
            }
            emitError(err);
          });
          this._filter.on("complete", this._complete.bind(this));
          let filterWrite = this._filter.write.bind(this._filter);
          this._inflate.on("data", function(chunk) {
            if (!leftToInflate) {
              return;
            }
            if (chunk.length > leftToInflate) {
              chunk = chunk.slice(0, leftToInflate);
            }
            leftToInflate -= chunk.length;
            filterWrite(chunk);
          });
          this._inflate.on("end", this._filter.end.bind(this._filter));
        }
      }
      this._inflate.write(data);
    };
    ParserAsync.prototype._handleMetaData = function(metaData) {
      this._metaData = metaData;
      this._bitmapInfo = Object.create(metaData);
      this._filter = new FilterAsync(this._bitmapInfo);
    };
    ParserAsync.prototype._handleTransColor = function(transColor) {
      this._bitmapInfo.transColor = transColor;
    };
    ParserAsync.prototype._handlePalette = function(palette) {
      this._bitmapInfo.palette = palette;
    };
    ParserAsync.prototype._simpleTransparency = function() {
      this._metaData.alpha = true;
    };
    ParserAsync.prototype._headersFinished = function() {
      this.emit("metadata", this._metaData);
    };
    ParserAsync.prototype._finished = function() {
      if (this.errord) {
        return;
      }
      if (!this._inflate) {
        this.emit("error", "No Inflate block");
      } else {
        this._inflate.end();
      }
    };
    ParserAsync.prototype._complete = function(filteredData) {
      if (this.errord) {
        return;
      }
      let normalisedBitmapData;
      try {
        let bitmapData = bitmapper.dataToBitMap(filteredData, this._bitmapInfo);
        normalisedBitmapData = formatNormaliser(bitmapData, this._bitmapInfo);
        bitmapData = null;
      } catch (ex) {
        this._handleError(ex);
        return;
      }
      this.emit("parsed", normalisedBitmapData);
    };
  }
});

// node_modules/pngjs/lib/bitpacker.js
var require_bitpacker = __commonJS({
  "node_modules/pngjs/lib/bitpacker.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    var constants = require_constants();
    module.exports = function(dataIn, width, height, options) {
      let outHasAlpha = [constants.COLORTYPE_COLOR_ALPHA, constants.COLORTYPE_ALPHA].indexOf(
        options.colorType
      ) !== -1;
      if (options.colorType === options.inputColorType) {
        let bigEndian = (function() {
          let buffer = new ArrayBuffer(2);
          new DataView(buffer).setInt16(
            0,
            256,
            true
            /* littleEndian */
          );
          return new Int16Array(buffer)[0] !== 256;
        })();
        if (options.bitDepth === 8 || options.bitDepth === 16 && bigEndian) {
          return dataIn;
        }
      }
      let data = options.bitDepth !== 16 ? dataIn : new Uint16Array(dataIn.buffer);
      let maxValue = 255;
      let inBpp = constants.COLORTYPE_TO_BPP_MAP[options.inputColorType];
      if (inBpp === 4 && !options.inputHasAlpha) {
        inBpp = 3;
      }
      let outBpp = constants.COLORTYPE_TO_BPP_MAP[options.colorType];
      if (options.bitDepth === 16) {
        maxValue = 65535;
        outBpp *= 2;
      }
      let outData = Buffer.alloc(width * height * outBpp);
      let inIndex = 0;
      let outIndex = 0;
      let bgColor = options.bgColor || {};
      if (bgColor.red === void 0) {
        bgColor.red = maxValue;
      }
      if (bgColor.green === void 0) {
        bgColor.green = maxValue;
      }
      if (bgColor.blue === void 0) {
        bgColor.blue = maxValue;
      }
      function getRGBA() {
        let red;
        let green;
        let blue;
        let alpha = maxValue;
        switch (options.inputColorType) {
          case constants.COLORTYPE_COLOR_ALPHA:
            alpha = data[inIndex + 3];
            red = data[inIndex];
            green = data[inIndex + 1];
            blue = data[inIndex + 2];
            break;
          case constants.COLORTYPE_COLOR:
            red = data[inIndex];
            green = data[inIndex + 1];
            blue = data[inIndex + 2];
            break;
          case constants.COLORTYPE_ALPHA:
            alpha = data[inIndex + 1];
            red = data[inIndex];
            green = red;
            blue = red;
            break;
          case constants.COLORTYPE_GRAYSCALE:
            red = data[inIndex];
            green = red;
            blue = red;
            break;
          default:
            throw new Error(
              "input color type:" + options.inputColorType + " is not supported at present"
            );
        }
        if (options.inputHasAlpha) {
          if (!outHasAlpha) {
            alpha /= maxValue;
            red = Math.min(
              Math.max(Math.round((1 - alpha) * bgColor.red + alpha * red), 0),
              maxValue
            );
            green = Math.min(
              Math.max(Math.round((1 - alpha) * bgColor.green + alpha * green), 0),
              maxValue
            );
            blue = Math.min(
              Math.max(Math.round((1 - alpha) * bgColor.blue + alpha * blue), 0),
              maxValue
            );
          }
        }
        return { red, green, blue, alpha };
      }
      for (let y = 0; y < height; y++) {
        for (let x = 0; x < width; x++) {
          let rgba = getRGBA(data, inIndex);
          switch (options.colorType) {
            case constants.COLORTYPE_COLOR_ALPHA:
            case constants.COLORTYPE_COLOR:
              if (options.bitDepth === 8) {
                outData[outIndex] = rgba.red;
                outData[outIndex + 1] = rgba.green;
                outData[outIndex + 2] = rgba.blue;
                if (outHasAlpha) {
                  outData[outIndex + 3] = rgba.alpha;
                }
              } else {
                outData.writeUInt16BE(rgba.red, outIndex);
                outData.writeUInt16BE(rgba.green, outIndex + 2);
                outData.writeUInt16BE(rgba.blue, outIndex + 4);
                if (outHasAlpha) {
                  outData.writeUInt16BE(rgba.alpha, outIndex + 6);
                }
              }
              break;
            case constants.COLORTYPE_ALPHA:
            case constants.COLORTYPE_GRAYSCALE: {
              let grayscale = (rgba.red + rgba.green + rgba.blue) / 3;
              if (options.bitDepth === 8) {
                outData[outIndex] = grayscale;
                if (outHasAlpha) {
                  outData[outIndex + 1] = rgba.alpha;
                }
              } else {
                outData.writeUInt16BE(grayscale, outIndex);
                if (outHasAlpha) {
                  outData.writeUInt16BE(rgba.alpha, outIndex + 2);
                }
              }
              break;
            }
            default:
              throw new Error("unrecognised color Type " + options.colorType);
          }
          inIndex += inBpp;
          outIndex += outBpp;
        }
      }
      return outData;
    };
  }
});

// node_modules/pngjs/lib/filter-pack.js
var require_filter_pack = __commonJS({
  "node_modules/pngjs/lib/filter-pack.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    var paethPredictor = require_paeth_predictor();
    function filterNone(pxData, pxPos, byteWidth, rawData, rawPos) {
      for (let x = 0; x < byteWidth; x++) {
        rawData[rawPos + x] = pxData[pxPos + x];
      }
    }
    function filterSumNone(pxData, pxPos, byteWidth) {
      let sum = 0;
      let length = pxPos + byteWidth;
      for (let i = pxPos; i < length; i++) {
        sum += Math.abs(pxData[i]);
      }
      return sum;
    }
    function filterSub(pxData, pxPos, byteWidth, rawData, rawPos, bpp) {
      for (let x = 0; x < byteWidth; x++) {
        let left = x >= bpp ? pxData[pxPos + x - bpp] : 0;
        let val = pxData[pxPos + x] - left;
        rawData[rawPos + x] = val;
      }
    }
    function filterSumSub(pxData, pxPos, byteWidth, bpp) {
      let sum = 0;
      for (let x = 0; x < byteWidth; x++) {
        let left = x >= bpp ? pxData[pxPos + x - bpp] : 0;
        let val = pxData[pxPos + x] - left;
        sum += Math.abs(val);
      }
      return sum;
    }
    function filterUp(pxData, pxPos, byteWidth, rawData, rawPos) {
      for (let x = 0; x < byteWidth; x++) {
        let up = pxPos > 0 ? pxData[pxPos + x - byteWidth] : 0;
        let val = pxData[pxPos + x] - up;
        rawData[rawPos + x] = val;
      }
    }
    function filterSumUp(pxData, pxPos, byteWidth) {
      let sum = 0;
      let length = pxPos + byteWidth;
      for (let x = pxPos; x < length; x++) {
        let up = pxPos > 0 ? pxData[x - byteWidth] : 0;
        let val = pxData[x] - up;
        sum += Math.abs(val);
      }
      return sum;
    }
    function filterAvg(pxData, pxPos, byteWidth, rawData, rawPos, bpp) {
      for (let x = 0; x < byteWidth; x++) {
        let left = x >= bpp ? pxData[pxPos + x - bpp] : 0;
        let up = pxPos > 0 ? pxData[pxPos + x - byteWidth] : 0;
        let val = pxData[pxPos + x] - (left + up >> 1);
        rawData[rawPos + x] = val;
      }
    }
    function filterSumAvg(pxData, pxPos, byteWidth, bpp) {
      let sum = 0;
      for (let x = 0; x < byteWidth; x++) {
        let left = x >= bpp ? pxData[pxPos + x - bpp] : 0;
        let up = pxPos > 0 ? pxData[pxPos + x - byteWidth] : 0;
        let val = pxData[pxPos + x] - (left + up >> 1);
        sum += Math.abs(val);
      }
      return sum;
    }
    function filterPaeth(pxData, pxPos, byteWidth, rawData, rawPos, bpp) {
      for (let x = 0; x < byteWidth; x++) {
        let left = x >= bpp ? pxData[pxPos + x - bpp] : 0;
        let up = pxPos > 0 ? pxData[pxPos + x - byteWidth] : 0;
        let upleft = pxPos > 0 && x >= bpp ? pxData[pxPos + x - (byteWidth + bpp)] : 0;
        let val = pxData[pxPos + x] - paethPredictor(left, up, upleft);
        rawData[rawPos + x] = val;
      }
    }
    function filterSumPaeth(pxData, pxPos, byteWidth, bpp) {
      let sum = 0;
      for (let x = 0; x < byteWidth; x++) {
        let left = x >= bpp ? pxData[pxPos + x - bpp] : 0;
        let up = pxPos > 0 ? pxData[pxPos + x - byteWidth] : 0;
        let upleft = pxPos > 0 && x >= bpp ? pxData[pxPos + x - (byteWidth + bpp)] : 0;
        let val = pxData[pxPos + x] - paethPredictor(left, up, upleft);
        sum += Math.abs(val);
      }
      return sum;
    }
    var filters = {
      0: filterNone,
      1: filterSub,
      2: filterUp,
      3: filterAvg,
      4: filterPaeth
    };
    var filterSums = {
      0: filterSumNone,
      1: filterSumSub,
      2: filterSumUp,
      3: filterSumAvg,
      4: filterSumPaeth
    };
    module.exports = function(pxData, width, height, options, bpp) {
      let filterTypes;
      if (!("filterType" in options) || options.filterType === -1) {
        filterTypes = [0, 1, 2, 3, 4];
      } else if (typeof options.filterType === "number") {
        filterTypes = [options.filterType];
      } else {
        throw new Error("unrecognised filter types");
      }
      if (options.bitDepth === 16) {
        bpp *= 2;
      }
      let byteWidth = width * bpp;
      let rawPos = 0;
      let pxPos = 0;
      let rawData = Buffer.alloc((byteWidth + 1) * height);
      let sel = filterTypes[0];
      for (let y = 0; y < height; y++) {
        if (filterTypes.length > 1) {
          let min = Infinity;
          for (let i = 0; i < filterTypes.length; i++) {
            let sum = filterSums[filterTypes[i]](pxData, pxPos, byteWidth, bpp);
            if (sum < min) {
              sel = filterTypes[i];
              min = sum;
            }
          }
        }
        rawData[rawPos] = sel;
        rawPos++;
        filters[sel](pxData, pxPos, byteWidth, rawData, rawPos, bpp);
        rawPos += byteWidth;
        pxPos += byteWidth;
      }
      return rawData;
    };
  }
});

// node_modules/pngjs/lib/packer.js
var require_packer = __commonJS({
  "node_modules/pngjs/lib/packer.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    var constants = require_constants();
    var CrcStream = require_crc();
    var bitPacker = require_bitpacker();
    var filter = require_filter_pack();
    var zlib = __require("zlib");
    var Packer = module.exports = function(options) {
      this._options = options;
      options.deflateChunkSize = options.deflateChunkSize || 32 * 1024;
      options.deflateLevel = options.deflateLevel != null ? options.deflateLevel : 9;
      options.deflateStrategy = options.deflateStrategy != null ? options.deflateStrategy : 3;
      options.inputHasAlpha = options.inputHasAlpha != null ? options.inputHasAlpha : true;
      options.deflateFactory = options.deflateFactory || zlib.createDeflate;
      options.bitDepth = options.bitDepth || 8;
      options.colorType = typeof options.colorType === "number" ? options.colorType : constants.COLORTYPE_COLOR_ALPHA;
      options.inputColorType = typeof options.inputColorType === "number" ? options.inputColorType : constants.COLORTYPE_COLOR_ALPHA;
      if ([
        constants.COLORTYPE_GRAYSCALE,
        constants.COLORTYPE_COLOR,
        constants.COLORTYPE_COLOR_ALPHA,
        constants.COLORTYPE_ALPHA
      ].indexOf(options.colorType) === -1) {
        throw new Error(
          "option color type:" + options.colorType + " is not supported at present"
        );
      }
      if ([
        constants.COLORTYPE_GRAYSCALE,
        constants.COLORTYPE_COLOR,
        constants.COLORTYPE_COLOR_ALPHA,
        constants.COLORTYPE_ALPHA
      ].indexOf(options.inputColorType) === -1) {
        throw new Error(
          "option input color type:" + options.inputColorType + " is not supported at present"
        );
      }
      if (options.bitDepth !== 8 && options.bitDepth !== 16) {
        throw new Error(
          "option bit depth:" + options.bitDepth + " is not supported at present"
        );
      }
    };
    Packer.prototype.getDeflateOptions = function() {
      return {
        chunkSize: this._options.deflateChunkSize,
        level: this._options.deflateLevel,
        strategy: this._options.deflateStrategy
      };
    };
    Packer.prototype.createDeflate = function() {
      return this._options.deflateFactory(this.getDeflateOptions());
    };
    Packer.prototype.filterData = function(data, width, height) {
      let packedData = bitPacker(data, width, height, this._options);
      let bpp = constants.COLORTYPE_TO_BPP_MAP[this._options.colorType];
      let filteredData = filter(packedData, width, height, this._options, bpp);
      return filteredData;
    };
    Packer.prototype._packChunk = function(type, data) {
      let len = data ? data.length : 0;
      let buf = Buffer.alloc(len + 12);
      buf.writeUInt32BE(len, 0);
      buf.writeUInt32BE(type, 4);
      if (data) {
        data.copy(buf, 8);
      }
      buf.writeInt32BE(
        CrcStream.crc32(buf.slice(4, buf.length - 4)),
        buf.length - 4
      );
      return buf;
    };
    Packer.prototype.packGAMA = function(gamma) {
      let buf = Buffer.alloc(4);
      buf.writeUInt32BE(Math.floor(gamma * constants.GAMMA_DIVISION), 0);
      return this._packChunk(constants.TYPE_gAMA, buf);
    };
    Packer.prototype.packIHDR = function(width, height) {
      let buf = Buffer.alloc(13);
      buf.writeUInt32BE(width, 0);
      buf.writeUInt32BE(height, 4);
      buf[8] = this._options.bitDepth;
      buf[9] = this._options.colorType;
      buf[10] = 0;
      buf[11] = 0;
      buf[12] = 0;
      return this._packChunk(constants.TYPE_IHDR, buf);
    };
    Packer.prototype.packIDAT = function(data) {
      return this._packChunk(constants.TYPE_IDAT, data);
    };
    Packer.prototype.packIEND = function() {
      return this._packChunk(constants.TYPE_IEND, null);
    };
  }
});

// node_modules/pngjs/lib/packer-async.js
var require_packer_async = __commonJS({
  "node_modules/pngjs/lib/packer-async.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    var util = __require("util");
    var Stream = __require("stream");
    var constants = require_constants();
    var Packer = require_packer();
    var PackerAsync = module.exports = function(opt) {
      Stream.call(this);
      let options = opt || {};
      this._packer = new Packer(options);
      this._deflate = this._packer.createDeflate();
      this.readable = true;
    };
    util.inherits(PackerAsync, Stream);
    PackerAsync.prototype.pack = function(data, width, height, gamma) {
      this.emit("data", Buffer.from(constants.PNG_SIGNATURE));
      this.emit("data", this._packer.packIHDR(width, height));
      if (gamma) {
        this.emit("data", this._packer.packGAMA(gamma));
      }
      let filteredData = this._packer.filterData(data, width, height);
      this._deflate.on("error", this.emit.bind(this, "error"));
      this._deflate.on(
        "data",
        function(compressedData) {
          this.emit("data", this._packer.packIDAT(compressedData));
        }.bind(this)
      );
      this._deflate.on(
        "end",
        function() {
          this.emit("data", this._packer.packIEND());
          this.emit("end");
        }.bind(this)
      );
      this._deflate.end(filteredData);
    };
  }
});

// node_modules/pngjs/lib/sync-inflate.js
var require_sync_inflate = __commonJS({
  "node_modules/pngjs/lib/sync-inflate.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    var assert = __require("assert").ok;
    var zlib = __require("zlib");
    var util = __require("util");
    var kMaxLength = __require("buffer").kMaxLength;
    function Inflate(opts) {
      if (!(this instanceof Inflate)) {
        return new Inflate(opts);
      }
      if (opts && opts.chunkSize < zlib.Z_MIN_CHUNK) {
        opts.chunkSize = zlib.Z_MIN_CHUNK;
      }
      zlib.Inflate.call(this, opts);
      this._offset = this._offset === void 0 ? this._outOffset : this._offset;
      this._buffer = this._buffer || this._outBuffer;
      if (opts && opts.maxLength != null) {
        this._maxLength = opts.maxLength;
      }
    }
    function createInflate(opts) {
      return new Inflate(opts);
    }
    function _close(engine, callback) {
      if (callback) {
        process.nextTick(callback);
      }
      if (!engine._handle) {
        return;
      }
      engine._handle.close();
      engine._handle = null;
    }
    Inflate.prototype._processChunk = function(chunk, flushFlag, asyncCb) {
      if (typeof asyncCb === "function") {
        return zlib.Inflate._processChunk.call(this, chunk, flushFlag, asyncCb);
      }
      let self = this;
      let availInBefore = chunk && chunk.length;
      let availOutBefore = this._chunkSize - this._offset;
      let leftToInflate = this._maxLength;
      let inOff = 0;
      let buffers = [];
      let nread = 0;
      let error;
      this.on("error", function(err) {
        error = err;
      });
      function handleChunk(availInAfter, availOutAfter) {
        if (self._hadError) {
          return;
        }
        let have = availOutBefore - availOutAfter;
        assert(have >= 0, "have should not go down");
        if (have > 0) {
          let out = self._buffer.slice(self._offset, self._offset + have);
          self._offset += have;
          if (out.length > leftToInflate) {
            out = out.slice(0, leftToInflate);
          }
          buffers.push(out);
          nread += out.length;
          leftToInflate -= out.length;
          if (leftToInflate === 0) {
            return false;
          }
        }
        if (availOutAfter === 0 || self._offset >= self._chunkSize) {
          availOutBefore = self._chunkSize;
          self._offset = 0;
          self._buffer = Buffer.allocUnsafe(self._chunkSize);
        }
        if (availOutAfter === 0) {
          inOff += availInBefore - availInAfter;
          availInBefore = availInAfter;
          return true;
        }
        return false;
      }
      assert(this._handle, "zlib binding closed");
      let res;
      do {
        res = this._handle.writeSync(
          flushFlag,
          chunk,
          // in
          inOff,
          // in_off
          availInBefore,
          // in_len
          this._buffer,
          // out
          this._offset,
          //out_off
          availOutBefore
        );
        res = res || this._writeState;
      } while (!this._hadError && handleChunk(res[0], res[1]));
      if (this._hadError) {
        throw error;
      }
      if (nread >= kMaxLength) {
        _close(this);
        throw new RangeError(
          "Cannot create final Buffer. It would be larger than 0x" + kMaxLength.toString(16) + " bytes"
        );
      }
      let buf = Buffer.concat(buffers, nread);
      _close(this);
      return buf;
    };
    util.inherits(Inflate, zlib.Inflate);
    function zlibBufferSync(engine, buffer) {
      if (typeof buffer === "string") {
        buffer = Buffer.from(buffer);
      }
      if (!(buffer instanceof Buffer)) {
        throw new TypeError("Not a string or buffer");
      }
      let flushFlag = engine._finishFlushFlag;
      if (flushFlag == null) {
        flushFlag = zlib.Z_FINISH;
      }
      return engine._processChunk(buffer, flushFlag);
    }
    function inflateSync(buffer, opts) {
      return zlibBufferSync(new Inflate(opts), buffer);
    }
    module.exports = exports = inflateSync;
    exports.Inflate = Inflate;
    exports.createInflate = createInflate;
    exports.inflateSync = inflateSync;
  }
});

// node_modules/pngjs/lib/sync-reader.js
var require_sync_reader = __commonJS({
  "node_modules/pngjs/lib/sync-reader.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    var SyncReader = module.exports = function(buffer) {
      this._buffer = buffer;
      this._reads = [];
    };
    SyncReader.prototype.read = function(length, callback) {
      this._reads.push({
        length: Math.abs(length),
        // if length < 0 then at most this length
        allowLess: length < 0,
        func: callback
      });
    };
    SyncReader.prototype.process = function() {
      while (this._reads.length > 0 && this._buffer.length) {
        let read = this._reads[0];
        if (this._buffer.length && (this._buffer.length >= read.length || read.allowLess)) {
          this._reads.shift();
          let buf = this._buffer;
          this._buffer = buf.slice(read.length);
          read.func.call(this, buf.slice(0, read.length));
        } else {
          break;
        }
      }
      if (this._reads.length > 0) {
        return new Error("There are some read requests waitng on finished stream");
      }
      if (this._buffer.length > 0) {
        return new Error("unrecognised content at end of stream");
      }
    };
  }
});

// node_modules/pngjs/lib/filter-parse-sync.js
var require_filter_parse_sync = __commonJS({
  "node_modules/pngjs/lib/filter-parse-sync.js"(exports) {
    "use strict";
    init_define_import_meta_env();
    var SyncReader = require_sync_reader();
    var Filter = require_filter_parse();
    exports.process = function(inBuffer, bitmapInfo) {
      let outBuffers = [];
      let reader = new SyncReader(inBuffer);
      let filter = new Filter(bitmapInfo, {
        read: reader.read.bind(reader),
        write: function(bufferPart) {
          outBuffers.push(bufferPart);
        },
        complete: function() {
        }
      });
      filter.start();
      reader.process();
      return Buffer.concat(outBuffers);
    };
  }
});

// node_modules/pngjs/lib/parser-sync.js
var require_parser_sync = __commonJS({
  "node_modules/pngjs/lib/parser-sync.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    var hasSyncZlib = true;
    var zlib = __require("zlib");
    var inflateSync = require_sync_inflate();
    if (!zlib.deflateSync) {
      hasSyncZlib = false;
    }
    var SyncReader = require_sync_reader();
    var FilterSync = require_filter_parse_sync();
    var Parser = require_parser();
    var bitmapper = require_bitmapper();
    var formatNormaliser = require_format_normaliser();
    module.exports = function(buffer, options) {
      if (!hasSyncZlib) {
        throw new Error(
          "To use the sync capability of this library in old node versions, please pin pngjs to v2.3.0"
        );
      }
      let err;
      function handleError(_err_) {
        err = _err_;
      }
      let metaData;
      function handleMetaData(_metaData_) {
        metaData = _metaData_;
      }
      function handleTransColor(transColor) {
        metaData.transColor = transColor;
      }
      function handlePalette(palette) {
        metaData.palette = palette;
      }
      function handleSimpleTransparency() {
        metaData.alpha = true;
      }
      let gamma;
      function handleGamma(_gamma_) {
        gamma = _gamma_;
      }
      let inflateDataList = [];
      function handleInflateData(inflatedData2) {
        inflateDataList.push(inflatedData2);
      }
      let reader = new SyncReader(buffer);
      let parser = new Parser(options, {
        read: reader.read.bind(reader),
        error: handleError,
        metadata: handleMetaData,
        gamma: handleGamma,
        palette: handlePalette,
        transColor: handleTransColor,
        inflateData: handleInflateData,
        simpleTransparency: handleSimpleTransparency
      });
      parser.start();
      reader.process();
      if (err) {
        throw err;
      }
      let inflateData = Buffer.concat(inflateDataList);
      inflateDataList.length = 0;
      let inflatedData;
      if (metaData.interlace) {
        inflatedData = zlib.inflateSync(inflateData);
      } else {
        let rowSize = (metaData.width * metaData.bpp * metaData.depth + 7 >> 3) + 1;
        let imageSize = rowSize * metaData.height;
        inflatedData = inflateSync(inflateData, {
          chunkSize: imageSize,
          maxLength: imageSize
        });
      }
      inflateData = null;
      if (!inflatedData || !inflatedData.length) {
        throw new Error("bad png - invalid inflate data response");
      }
      let unfilteredData = FilterSync.process(inflatedData, metaData);
      inflateData = null;
      let bitmapData = bitmapper.dataToBitMap(unfilteredData, metaData);
      unfilteredData = null;
      let normalisedBitmapData = formatNormaliser(bitmapData, metaData);
      metaData.data = normalisedBitmapData;
      metaData.gamma = gamma || 0;
      return metaData;
    };
  }
});

// node_modules/pngjs/lib/packer-sync.js
var require_packer_sync = __commonJS({
  "node_modules/pngjs/lib/packer-sync.js"(exports, module) {
    "use strict";
    init_define_import_meta_env();
    var hasSyncZlib = true;
    var zlib = __require("zlib");
    if (!zlib.deflateSync) {
      hasSyncZlib = false;
    }
    var constants = require_constants();
    var Packer = require_packer();
    module.exports = function(metaData, opt) {
      if (!hasSyncZlib) {
        throw new Error(
          "To use the sync capability of this library in old node versions, please pin pngjs to v2.3.0"
        );
      }
      let options = opt || {};
      let packer = new Packer(options);
      let chunks = [];
      chunks.push(Buffer.from(constants.PNG_SIGNATURE));
      chunks.push(packer.packIHDR(metaData.width, metaData.height));
      if (metaData.gamma) {
        chunks.push(packer.packGAMA(metaData.gamma));
      }
      let filteredData = packer.filterData(
        metaData.data,
        metaData.width,
        metaData.height
      );
      let compressedData = zlib.deflateSync(
        filteredData,
        packer.getDeflateOptions()
      );
      filteredData = null;
      if (!compressedData || !compressedData.length) {
        throw new Error("bad png - invalid compressed data response");
      }
      chunks.push(packer.packIDAT(compressedData));
      chunks.push(packer.packIEND());
      return Buffer.concat(chunks);
    };
  }
});

// node_modules/pngjs/lib/png-sync.js
var require_png_sync = __commonJS({
  "node_modules/pngjs/lib/png-sync.js"(exports) {
    "use strict";
    init_define_import_meta_env();
    var parse = require_parser_sync();
    var pack = require_packer_sync();
    exports.read = function(buffer, options) {
      return parse(buffer, options || {});
    };
    exports.write = function(png, options) {
      return pack(png, options);
    };
  }
});

// node_modules/pngjs/lib/png.js
var require_png = __commonJS({
  "node_modules/pngjs/lib/png.js"(exports) {
    "use strict";
    init_define_import_meta_env();
    var util = __require("util");
    var Stream = __require("stream");
    var Parser = require_parser_async();
    var Packer = require_packer_async();
    var PNGSync = require_png_sync();
    var PNG = exports.PNG = function(options) {
      Stream.call(this);
      options = options || {};
      this.width = options.width | 0;
      this.height = options.height | 0;
      this.data = this.width > 0 && this.height > 0 ? Buffer.alloc(4 * this.width * this.height) : null;
      if (options.fill && this.data) {
        this.data.fill(0);
      }
      this.gamma = 0;
      this.readable = this.writable = true;
      this._parser = new Parser(options);
      this._parser.on("error", this.emit.bind(this, "error"));
      this._parser.on("close", this._handleClose.bind(this));
      this._parser.on("metadata", this._metadata.bind(this));
      this._parser.on("gamma", this._gamma.bind(this));
      this._parser.on(
        "parsed",
        function(data) {
          this.data = data;
          this.emit("parsed", data);
        }.bind(this)
      );
      this._packer = new Packer(options);
      this._packer.on("data", this.emit.bind(this, "data"));
      this._packer.on("end", this.emit.bind(this, "end"));
      this._parser.on("close", this._handleClose.bind(this));
      this._packer.on("error", this.emit.bind(this, "error"));
    };
    util.inherits(PNG, Stream);
    PNG.sync = PNGSync;
    PNG.prototype.pack = function() {
      if (!this.data || !this.data.length) {
        this.emit("error", "No data provided");
        return this;
      }
      process.nextTick(
        function() {
          this._packer.pack(this.data, this.width, this.height, this.gamma);
        }.bind(this)
      );
      return this;
    };
    PNG.prototype.parse = function(data, callback) {
      if (callback) {
        let onParsed, onError;
        onParsed = function(parsedData) {
          this.removeListener("error", onError);
          this.data = parsedData;
          callback(null, this);
        }.bind(this);
        onError = function(err) {
          this.removeListener("parsed", onParsed);
          callback(err, null);
        }.bind(this);
        this.once("parsed", onParsed);
        this.once("error", onError);
      }
      this.end(data);
      return this;
    };
    PNG.prototype.write = function(data) {
      this._parser.write(data);
      return true;
    };
    PNG.prototype.end = function(data) {
      this._parser.end(data);
    };
    PNG.prototype._metadata = function(metadata) {
      this.width = metadata.width;
      this.height = metadata.height;
      this.emit("metadata", metadata);
    };
    PNG.prototype._gamma = function(gamma) {
      this.gamma = gamma;
    };
    PNG.prototype._handleClose = function() {
      if (!this._parser.writable && !this._packer.readable) {
        this.emit("close");
      }
    };
    PNG.bitblt = function(src, dst, srcX, srcY, width, height, deltaX, deltaY) {
      srcX |= 0;
      srcY |= 0;
      width |= 0;
      height |= 0;
      deltaX |= 0;
      deltaY |= 0;
      if (srcX > src.width || srcY > src.height || srcX + width > src.width || srcY + height > src.height) {
        throw new Error("bitblt reading outside image");
      }
      if (deltaX > dst.width || deltaY > dst.height || deltaX + width > dst.width || deltaY + height > dst.height) {
        throw new Error("bitblt writing outside image");
      }
      for (let y = 0; y < height; y++) {
        src.data.copy(
          dst.data,
          (deltaY + y) * dst.width + deltaX << 2,
          (srcY + y) * src.width + srcX << 2,
          (srcY + y) * src.width + srcX + width << 2
        );
      }
    };
    PNG.prototype.bitblt = function(dst, srcX, srcY, width, height, deltaX, deltaY) {
      PNG.bitblt(this, dst, srcX, srcY, width, height, deltaX, deltaY);
      return this;
    };
    PNG.adjustGamma = function(src) {
      if (src.gamma) {
        for (let y = 0; y < src.height; y++) {
          for (let x = 0; x < src.width; x++) {
            let idx = src.width * y + x << 2;
            for (let i = 0; i < 3; i++) {
              let sample = src.data[idx + i] / 255;
              sample = Math.pow(sample, 1 / 2.2 / src.gamma);
              src.data[idx + i] = Math.round(sample * 255);
            }
          }
        }
        src.gamma = 0;
      }
    };
    PNG.prototype.adjustGamma = function() {
      PNG.adjustGamma(this);
    };
  }
});

// node_modules/qrcode/lib/renderer/utils.js
var require_utils2 = __commonJS({
  "node_modules/qrcode/lib/renderer/utils.js"(exports) {
    init_define_import_meta_env();
    function hex2rgba(hex) {
      if (typeof hex === "number") {
        hex = hex.toString();
      }
      if (typeof hex !== "string") {
        throw new Error("Color should be defined as hex string");
      }
      let hexCode = hex.slice().replace("#", "").split("");
      if (hexCode.length < 3 || hexCode.length === 5 || hexCode.length > 8) {
        throw new Error("Invalid hex color: " + hex);
      }
      if (hexCode.length === 3 || hexCode.length === 4) {
        hexCode = Array.prototype.concat.apply([], hexCode.map(function(c) {
          return [c, c];
        }));
      }
      if (hexCode.length === 6) hexCode.push("F", "F");
      const hexValue = parseInt(hexCode.join(""), 16);
      return {
        r: hexValue >> 24 & 255,
        g: hexValue >> 16 & 255,
        b: hexValue >> 8 & 255,
        a: hexValue & 255,
        hex: "#" + hexCode.slice(0, 6).join("")
      };
    }
    exports.getOptions = function getOptions(options) {
      if (!options) options = {};
      if (!options.color) options.color = {};
      const margin = typeof options.margin === "undefined" || options.margin === null || options.margin < 0 ? 4 : options.margin;
      const width = options.width && options.width >= 21 ? options.width : void 0;
      const scale = options.scale || 4;
      return {
        width,
        scale: width ? 4 : scale,
        margin,
        color: {
          dark: hex2rgba(options.color.dark || "#000000ff"),
          light: hex2rgba(options.color.light || "#ffffffff")
        },
        type: options.type,
        rendererOpts: options.rendererOpts || {}
      };
    };
    exports.getScale = function getScale(qrSize, opts) {
      return opts.width && opts.width >= qrSize + opts.margin * 2 ? opts.width / (qrSize + opts.margin * 2) : opts.scale;
    };
    exports.getImageWidth = function getImageWidth(qrSize, opts) {
      const scale = exports.getScale(qrSize, opts);
      return Math.floor((qrSize + opts.margin * 2) * scale);
    };
    exports.qrToImageData = function qrToImageData(imgData, qr, opts) {
      const size = qr.modules.size;
      const data = qr.modules.data;
      const scale = exports.getScale(size, opts);
      const symbolSize = Math.floor((size + opts.margin * 2) * scale);
      const scaledMargin = opts.margin * scale;
      const palette = [opts.color.light, opts.color.dark];
      for (let i = 0; i < symbolSize; i++) {
        for (let j = 0; j < symbolSize; j++) {
          let posDst = (i * symbolSize + j) * 4;
          let pxColor = opts.color.light;
          if (i >= scaledMargin && j >= scaledMargin && i < symbolSize - scaledMargin && j < symbolSize - scaledMargin) {
            const iSrc = Math.floor((i - scaledMargin) / scale);
            const jSrc = Math.floor((j - scaledMargin) / scale);
            pxColor = palette[data[iSrc * size + jSrc] ? 1 : 0];
          }
          imgData[posDst++] = pxColor.r;
          imgData[posDst++] = pxColor.g;
          imgData[posDst++] = pxColor.b;
          imgData[posDst] = pxColor.a;
        }
      }
    };
  }
});

// node_modules/qrcode/lib/renderer/png.js
var require_png2 = __commonJS({
  "node_modules/qrcode/lib/renderer/png.js"(exports) {
    init_define_import_meta_env();
    var fs = __require("fs");
    var PNG = require_png().PNG;
    var Utils = require_utils2();
    exports.render = function render(qrData2, options) {
      const opts = Utils.getOptions(options);
      const pngOpts = opts.rendererOpts;
      const size = Utils.getImageWidth(qrData2.modules.size, opts);
      pngOpts.width = size;
      pngOpts.height = size;
      const pngImage = new PNG(pngOpts);
      Utils.qrToImageData(pngImage.data, qrData2, opts);
      return pngImage;
    };
    exports.renderToDataURL = function renderToDataURL(qrData2, options, cb) {
      if (typeof cb === "undefined") {
        cb = options;
        options = void 0;
      }
      exports.renderToBuffer(qrData2, options, function(err, output) {
        if (err) cb(err);
        let url = "data:image/png;base64,";
        url += output.toString("base64");
        cb(null, url);
      });
    };
    exports.renderToBuffer = function renderToBuffer(qrData2, options, cb) {
      if (typeof cb === "undefined") {
        cb = options;
        options = void 0;
      }
      const png = exports.render(qrData2, options);
      const buffer = [];
      png.on("error", cb);
      png.on("data", function(data) {
        buffer.push(data);
      });
      png.on("end", function() {
        cb(null, Buffer.concat(buffer));
      });
      png.pack();
    };
    exports.renderToFile = function renderToFile(path, qrData2, options, cb) {
      if (typeof cb === "undefined") {
        cb = options;
        options = void 0;
      }
      let called = false;
      const done = (...args) => {
        if (called) return;
        called = true;
        cb.apply(null, args);
      };
      const stream = fs.createWriteStream(path);
      stream.on("error", done);
      stream.on("close", done);
      exports.renderToFileStream(stream, qrData2, options);
    };
    exports.renderToFileStream = function renderToFileStream(stream, qrData2, options) {
      const png = exports.render(qrData2, options);
      png.pack().pipe(stream);
    };
  }
});

// node_modules/qrcode/lib/renderer/utf8.js
var require_utf8 = __commonJS({
  "node_modules/qrcode/lib/renderer/utf8.js"(exports) {
    init_define_import_meta_env();
    var Utils = require_utils2();
    var BLOCK_CHAR = {
      WW: " ",
      WB: "\u2584",
      BB: "\u2588",
      BW: "\u2580"
    };
    var INVERTED_BLOCK_CHAR = {
      BB: " ",
      BW: "\u2584",
      WW: "\u2588",
      WB: "\u2580"
    };
    function getBlockChar(top, bottom, blocks2) {
      if (top && bottom) return blocks2.BB;
      if (top && !bottom) return blocks2.BW;
      if (!top && bottom) return blocks2.WB;
      return blocks2.WW;
    }
    exports.render = function(qrData2, options, cb) {
      const opts = Utils.getOptions(options);
      let blocks2 = BLOCK_CHAR;
      if (opts.color.dark.hex === "#ffffff" || opts.color.light.hex === "#000000") {
        blocks2 = INVERTED_BLOCK_CHAR;
      }
      const size = qrData2.modules.size;
      const data = qrData2.modules.data;
      let output = "";
      let hMargin = Array(size + opts.margin * 2 + 1).join(blocks2.WW);
      hMargin = Array(opts.margin / 2 + 1).join(hMargin + "\n");
      const vMargin = Array(opts.margin + 1).join(blocks2.WW);
      output += hMargin;
      for (let i = 0; i < size; i += 2) {
        output += vMargin;
        for (let j = 0; j < size; j++) {
          const topModule = data[i * size + j];
          const bottomModule = data[(i + 1) * size + j];
          output += getBlockChar(topModule, bottomModule, blocks2);
        }
        output += vMargin + "\n";
      }
      output += hMargin.slice(0, -1);
      if (typeof cb === "function") {
        cb(null, output);
      }
      return output;
    };
    exports.renderToFile = function renderToFile(path, qrData2, options, cb) {
      if (typeof cb === "undefined") {
        cb = options;
        options = void 0;
      }
      const fs = __require("fs");
      const utf8 = exports.render(qrData2, options);
      fs.writeFile(path, utf8, cb);
    };
  }
});

// node_modules/qrcode/lib/renderer/terminal/terminal.js
var require_terminal = __commonJS({
  "node_modules/qrcode/lib/renderer/terminal/terminal.js"(exports) {
    init_define_import_meta_env();
    exports.render = function(qrData2, options, cb) {
      const size = qrData2.modules.size;
      const data = qrData2.modules.data;
      const black = "\x1B[40m  \x1B[0m";
      const white = "\x1B[47m  \x1B[0m";
      let output = "";
      const hMargin = Array(size + 3).join(white);
      const vMargin = Array(2).join(white);
      output += hMargin + "\n";
      for (let i = 0; i < size; ++i) {
        output += white;
        for (let j = 0; j < size; j++) {
          output += data[i * size + j] ? black : white;
        }
        output += vMargin + "\n";
      }
      output += hMargin + "\n";
      if (typeof cb === "function") {
        cb(null, output);
      }
      return output;
    };
  }
});

// node_modules/qrcode/lib/renderer/terminal/terminal-small.js
var require_terminal_small = __commonJS({
  "node_modules/qrcode/lib/renderer/terminal/terminal-small.js"(exports) {
    init_define_import_meta_env();
    var backgroundWhite = "\x1B[47m";
    var backgroundBlack = "\x1B[40m";
    var foregroundWhite = "\x1B[37m";
    var foregroundBlack = "\x1B[30m";
    var reset = "\x1B[0m";
    var lineSetupNormal = backgroundWhite + foregroundBlack;
    var lineSetupInverse = backgroundBlack + foregroundWhite;
    var createPalette = function(lineSetup, foregroundWhite2, foregroundBlack2) {
      return {
        // 1 ... white, 2 ... black, 0 ... transparent (default)
        "00": reset + " " + lineSetup,
        "01": reset + foregroundWhite2 + "\u2584" + lineSetup,
        "02": reset + foregroundBlack2 + "\u2584" + lineSetup,
        10: reset + foregroundWhite2 + "\u2580" + lineSetup,
        11: " ",
        12: "\u2584",
        20: reset + foregroundBlack2 + "\u2580" + lineSetup,
        21: "\u2580",
        22: "\u2588"
      };
    };
    var mkCodePixel = function(modules, size, x, y) {
      const sizePlus = size + 1;
      if (x >= sizePlus || y >= sizePlus || y < -1 || x < -1) return "0";
      if (x >= size || y >= size || y < 0 || x < 0) return "1";
      const idx = y * size + x;
      return modules[idx] ? "2" : "1";
    };
    var mkCode = function(modules, size, x, y) {
      return mkCodePixel(modules, size, x, y) + mkCodePixel(modules, size, x, y + 1);
    };
    exports.render = function(qrData2, options, cb) {
      const size = qrData2.modules.size;
      const data = qrData2.modules.data;
      const inverse = !!(options && options.inverse);
      const lineSetup = options && options.inverse ? lineSetupInverse : lineSetupNormal;
      const white = inverse ? foregroundBlack : foregroundWhite;
      const black = inverse ? foregroundWhite : foregroundBlack;
      const palette = createPalette(lineSetup, white, black);
      const newLine = reset + "\n" + lineSetup;
      let output = lineSetup;
      for (let y = -1; y < size + 1; y += 2) {
        for (let x = -1; x < size; x++) {
          output += palette[mkCode(data, size, x, y)];
        }
        output += palette[mkCode(data, size, size, y)] + newLine;
      }
      output += reset;
      if (typeof cb === "function") {
        cb(null, output);
      }
      return output;
    };
  }
});

// node_modules/qrcode/lib/renderer/terminal.js
var require_terminal2 = __commonJS({
  "node_modules/qrcode/lib/renderer/terminal.js"(exports) {
    init_define_import_meta_env();
    var big = require_terminal();
    var small = require_terminal_small();
    exports.render = function(qrData2, options, cb) {
      if (options && options.small) {
        return small.render(qrData2, options, cb);
      }
      return big.render(qrData2, options, cb);
    };
  }
});

// node_modules/qrcode/lib/renderer/svg-tag.js
var require_svg_tag = __commonJS({
  "node_modules/qrcode/lib/renderer/svg-tag.js"(exports) {
    init_define_import_meta_env();
    var Utils = require_utils2();
    function getColorAttrib(color, attrib) {
      const alpha = color.a / 255;
      const str = attrib + '="' + color.hex + '"';
      return alpha < 1 ? str + " " + attrib + '-opacity="' + alpha.toFixed(2).slice(1) + '"' : str;
    }
    function svgCmd(cmd, x, y) {
      let str = cmd + x;
      if (typeof y !== "undefined") str += " " + y;
      return str;
    }
    function qrToPath(data, size, margin) {
      let path = "";
      let moveBy = 0;
      let newRow = false;
      let lineLength = 0;
      for (let i = 0; i < data.length; i++) {
        const col = Math.floor(i % size);
        const row = Math.floor(i / size);
        if (!col && !newRow) newRow = true;
        if (data[i]) {
          lineLength++;
          if (!(i > 0 && col > 0 && data[i - 1])) {
            path += newRow ? svgCmd("M", col + margin, 0.5 + row + margin) : svgCmd("m", moveBy, 0);
            moveBy = 0;
            newRow = false;
          }
          if (!(col + 1 < size && data[i + 1])) {
            path += svgCmd("h", lineLength);
            lineLength = 0;
          }
        } else {
          moveBy++;
        }
      }
      return path;
    }
    exports.render = function render(qrData2, options, cb) {
      const opts = Utils.getOptions(options);
      const size = qrData2.modules.size;
      const data = qrData2.modules.data;
      const qrcodesize = size + opts.margin * 2;
      const bg = !opts.color.light.a ? "" : "<path " + getColorAttrib(opts.color.light, "fill") + ' d="M0 0h' + qrcodesize + "v" + qrcodesize + 'H0z"/>';
      const path = "<path " + getColorAttrib(opts.color.dark, "stroke") + ' d="' + qrToPath(data, size, opts.margin) + '"/>';
      const viewBox = 'viewBox="0 0 ' + qrcodesize + " " + qrcodesize + '"';
      const width = !opts.width ? "" : 'width="' + opts.width + '" height="' + opts.width + '" ';
      const svgTag = '<svg xmlns="http://www.w3.org/2000/svg" ' + width + viewBox + ' shape-rendering="crispEdges">' + bg + path + "</svg>\n";
      if (typeof cb === "function") {
        cb(null, svgTag);
      }
      return svgTag;
    };
  }
});

// node_modules/qrcode/lib/renderer/svg.js
var require_svg = __commonJS({
  "node_modules/qrcode/lib/renderer/svg.js"(exports) {
    init_define_import_meta_env();
    var svgTagRenderer = require_svg_tag();
    exports.render = svgTagRenderer.render;
    exports.renderToFile = function renderToFile(path, qrData2, options, cb) {
      if (typeof cb === "undefined") {
        cb = options;
        options = void 0;
      }
      const fs = __require("fs");
      const svgTag = exports.render(qrData2, options);
      const xmlStr = '<?xml version="1.0" encoding="utf-8"?><!DOCTYPE svg PUBLIC "-//W3C//DTD SVG 1.1//EN" "http://www.w3.org/Graphics/SVG/1.1/DTD/svg11.dtd">' + svgTag;
      fs.writeFile(path, xmlStr, cb);
    };
  }
});

// node_modules/qrcode/lib/renderer/canvas.js
var require_canvas = __commonJS({
  "node_modules/qrcode/lib/renderer/canvas.js"(exports) {
    init_define_import_meta_env();
    var Utils = require_utils2();
    function clearCanvas(ctx, canvas, size) {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      if (!canvas.style) canvas.style = {};
      canvas.height = size;
      canvas.width = size;
      canvas.style.height = size + "px";
      canvas.style.width = size + "px";
    }
    function getCanvasElement() {
      try {
        return document.createElement("canvas");
      } catch (e) {
        throw new Error("You need to specify a canvas element");
      }
    }
    exports.render = function render(qrData2, canvas, options) {
      let opts = options;
      let canvasEl = canvas;
      if (typeof opts === "undefined" && (!canvas || !canvas.getContext)) {
        opts = canvas;
        canvas = void 0;
      }
      if (!canvas) {
        canvasEl = getCanvasElement();
      }
      opts = Utils.getOptions(opts);
      const size = Utils.getImageWidth(qrData2.modules.size, opts);
      const ctx = canvasEl.getContext("2d");
      const image = ctx.createImageData(size, size);
      Utils.qrToImageData(image.data, qrData2, opts);
      clearCanvas(ctx, canvasEl, size);
      ctx.putImageData(image, 0, 0);
      return canvasEl;
    };
    exports.renderToDataURL = function renderToDataURL(qrData2, canvas, options) {
      let opts = options;
      if (typeof opts === "undefined" && (!canvas || !canvas.getContext)) {
        opts = canvas;
        canvas = void 0;
      }
      if (!opts) opts = {};
      const canvasEl = exports.render(qrData2, canvas, opts);
      const type = opts.type || "image/png";
      const rendererOpts = opts.rendererOpts || {};
      return canvasEl.toDataURL(type, rendererOpts.quality);
    };
  }
});

// node_modules/qrcode/lib/browser.js
var require_browser = __commonJS({
  "node_modules/qrcode/lib/browser.js"(exports) {
    init_define_import_meta_env();
    var canPromise = require_can_promise();
    var QRCode = require_qrcode();
    var CanvasRenderer = require_canvas();
    var SvgRenderer = require_svg_tag();
    function renderCanvas(renderFunc, canvas, text, opts, cb) {
      const args = [].slice.call(arguments, 1);
      const argsNum = args.length;
      const isLastArgCb = typeof args[argsNum - 1] === "function";
      if (!isLastArgCb && !canPromise()) {
        throw new Error("Callback required as last argument");
      }
      if (isLastArgCb) {
        if (argsNum < 2) {
          throw new Error("Too few arguments provided");
        }
        if (argsNum === 2) {
          cb = text;
          text = canvas;
          canvas = opts = void 0;
        } else if (argsNum === 3) {
          if (canvas.getContext && typeof cb === "undefined") {
            cb = opts;
            opts = void 0;
          } else {
            cb = opts;
            opts = text;
            text = canvas;
            canvas = void 0;
          }
        }
      } else {
        if (argsNum < 1) {
          throw new Error("Too few arguments provided");
        }
        if (argsNum === 1) {
          text = canvas;
          canvas = opts = void 0;
        } else if (argsNum === 2 && !canvas.getContext) {
          opts = text;
          text = canvas;
          canvas = void 0;
        }
        return new Promise(function(resolve, reject) {
          try {
            const data = QRCode.create(text, opts);
            resolve(renderFunc(data, canvas, opts));
          } catch (e) {
            reject(e);
          }
        });
      }
      try {
        const data = QRCode.create(text, opts);
        cb(null, renderFunc(data, canvas, opts));
      } catch (e) {
        cb(e);
      }
    }
    exports.create = QRCode.create;
    exports.toCanvas = renderCanvas.bind(null, CanvasRenderer.render);
    exports.toDataURL = renderCanvas.bind(null, CanvasRenderer.renderToDataURL);
    exports.toString = renderCanvas.bind(null, function(data, _, opts) {
      return SvgRenderer.render(data, opts);
    });
  }
});

// node_modules/qrcode/lib/server.js
var require_server = __commonJS({
  "node_modules/qrcode/lib/server.js"(exports) {
    init_define_import_meta_env();
    var canPromise = require_can_promise();
    var QRCode = require_qrcode();
    var PngRenderer = require_png2();
    var Utf8Renderer = require_utf8();
    var TerminalRenderer = require_terminal2();
    var SvgRenderer = require_svg();
    function checkParams(text, opts, cb) {
      if (typeof text === "undefined") {
        throw new Error("String required as first argument");
      }
      if (typeof cb === "undefined") {
        cb = opts;
        opts = {};
      }
      if (typeof cb !== "function") {
        if (!canPromise()) {
          throw new Error("Callback required as last argument");
        } else {
          opts = cb || {};
          cb = null;
        }
      }
      return {
        opts,
        cb
      };
    }
    function getTypeFromFilename(path) {
      return path.slice((path.lastIndexOf(".") - 1 >>> 0) + 2).toLowerCase();
    }
    function getRendererFromType(type) {
      switch (type) {
        case "svg":
          return SvgRenderer;
        case "txt":
        case "utf8":
          return Utf8Renderer;
        case "png":
        case "image/png":
        default:
          return PngRenderer;
      }
    }
    function getStringRendererFromType(type) {
      switch (type) {
        case "svg":
          return SvgRenderer;
        case "terminal":
          return TerminalRenderer;
        case "utf8":
        default:
          return Utf8Renderer;
      }
    }
    function render(renderFunc, text, params) {
      if (!params.cb) {
        return new Promise(function(resolve, reject) {
          try {
            const data = QRCode.create(text, params.opts);
            return renderFunc(data, params.opts, function(err, data2) {
              return err ? reject(err) : resolve(data2);
            });
          } catch (e) {
            reject(e);
          }
        });
      }
      try {
        const data = QRCode.create(text, params.opts);
        return renderFunc(data, params.opts, params.cb);
      } catch (e) {
        params.cb(e);
      }
    }
    exports.create = QRCode.create;
    exports.toCanvas = require_browser().toCanvas;
    exports.toString = function toString(text, opts, cb) {
      const params = checkParams(text, opts, cb);
      const type = params.opts ? params.opts.type : void 0;
      const renderer = getStringRendererFromType(type);
      return render(renderer.render, text, params);
    };
    exports.toDataURL = function toDataURL(text, opts, cb) {
      const params = checkParams(text, opts, cb);
      const renderer = getRendererFromType(params.opts.type);
      return render(renderer.renderToDataURL, text, params);
    };
    exports.toBuffer = function toBuffer(text, opts, cb) {
      const params = checkParams(text, opts, cb);
      const renderer = getRendererFromType(params.opts.type);
      return render(renderer.renderToBuffer, text, params);
    };
    exports.toFile = function toFile(path, text, opts, cb) {
      if (typeof path !== "string" || !(typeof text === "string" || typeof text === "object")) {
        throw new Error("Invalid argument");
      }
      if (arguments.length < 3 && !canPromise()) {
        throw new Error("Too few arguments provided");
      }
      const params = checkParams(text, opts, cb);
      const type = params.opts.type || getTypeFromFilename(path);
      const renderer = getRendererFromType(type);
      const renderToFile = renderer.renderToFile.bind(null, path);
      return render(renderToFile, text, params);
    };
    exports.toFileStream = function toFileStream(stream, text, opts) {
      if (arguments.length < 2) {
        throw new Error("Too few arguments provided");
      }
      const params = checkParams(text, opts, stream.emit.bind(stream, "error"));
      const renderer = getRendererFromType("png");
      const renderToFileStream = renderer.renderToFileStream.bind(null, stream);
      render(renderToFileStream, text, params);
    };
  }
});

// node_modules/qrcode/lib/index.js
var require_lib = __commonJS({
  "node_modules/qrcode/lib/index.js"(exports, module) {
    init_define_import_meta_env();
    module.exports = require_server();
  }
});

// src/server.js
init_define_import_meta_env();
import http from "node:http";
import crypto from "node:crypto";
import { createRequire } from "node:module";

// src/invoice.js
init_define_import_meta_env();
var esc = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);
var money = (n) => (Math.round((Number(n) || 0) * 100) / 100).toFixed(2);
var PAYS = { cash: "\u0646\u0642\u062F\u064A", transfer: "\u062A\u062D\u0648\u064A\u0644 \u0628\u0646\u0643\u064A", card: "\u0634\u0628\u0643\u0629 / \u0645\u062F\u0649", cheque: "\u0634\u064A\u0643", credit: "\u0622\u062C\u0644" };
var ONES = ["", "\u0648\u0627\u062D\u062F", "\u0627\u062B\u0646\u0627\u0646", "\u062B\u0644\u0627\u062B\u0629", "\u0623\u0631\u0628\u0639\u0629", "\u062E\u0645\u0633\u0629", "\u0633\u062A\u0629", "\u0633\u0628\u0639\u0629", "\u062B\u0645\u0627\u0646\u064A\u0629", "\u062A\u0633\u0639\u0629", "\u0639\u0634\u0631\u0629", "\u0623\u062D\u062F \u0639\u0634\u0631", "\u0627\u062B\u0646\u0627 \u0639\u0634\u0631", "\u062B\u0644\u0627\u062B\u0629 \u0639\u0634\u0631", "\u0623\u0631\u0628\u0639\u0629 \u0639\u0634\u0631", "\u062E\u0645\u0633\u0629 \u0639\u0634\u0631", "\u0633\u062A\u0629 \u0639\u0634\u0631", "\u0633\u0628\u0639\u0629 \u0639\u0634\u0631", "\u062B\u0645\u0627\u0646\u064A\u0629 \u0639\u0634\u0631", "\u062A\u0633\u0639\u0629 \u0639\u0634\u0631"];
var TENS = ["", "", "\u0639\u0634\u0631\u0648\u0646", "\u062B\u0644\u0627\u062B\u0648\u0646", "\u0623\u0631\u0628\u0639\u0648\u0646", "\u062E\u0645\u0633\u0648\u0646", "\u0633\u062A\u0648\u0646", "\u0633\u0628\u0639\u0648\u0646", "\u062B\u0645\u0627\u0646\u0648\u0646", "\u062A\u0633\u0639\u0648\u0646"];
var HUNDS = ["", "\u0645\u0626\u0629", "\u0645\u0626\u062A\u0627\u0646", "\u062B\u0644\u0627\u062B\u0645\u0626\u0629", "\u0623\u0631\u0628\u0639\u0645\u0626\u0629", "\u062E\u0645\u0633\u0645\u0626\u0629", "\u0633\u062A\u0645\u0626\u0629", "\u0633\u0628\u0639\u0645\u0626\u0629", "\u062B\u0645\u0627\u0646\u0645\u0626\u0629", "\u062A\u0633\u0639\u0645\u0626\u0629"];
function ar999(n) {
  const h = Math.floor(n / 100), r = n % 100, p = [];
  if (h) p.push(HUNDS[h]);
  if (r) p.push(r < 20 ? ONES[r] : r % 10 ? ONES[r % 10] + " \u0648" + TENS[Math.floor(r / 10)] : TENS[Math.floor(r / 10)]);
  return p.join(" \u0648");
}
function arScale(n, one, two, few, many) {
  if (n === 1) return one;
  if (n === 2) return two;
  if (n >= 3 && n <= 10) return ar999(n) + " " + few;
  return ar999(n) + " " + many;
}
function arWords(num2) {
  let n = Math.floor(Math.abs(Number(num2) || 0));
  if (n === 0) return "\u0635\u0641\u0631";
  const parts = [];
  const m = Math.floor(n / 1e6);
  n %= 1e6;
  const th = Math.floor(n / 1e3);
  n %= 1e3;
  if (m) parts.push(arScale(m, "\u0645\u0644\u064A\u0648\u0646", "\u0645\u0644\u064A\u0648\u0646\u0627\u0646", "\u0645\u0644\u0627\u064A\u064A\u0646", "\u0645\u0644\u064A\u0648\u0646"));
  if (th) parts.push(arScale(th, "\u0623\u0644\u0641", "\u0623\u0644\u0641\u0627\u0646", "\u0622\u0644\u0627\u0641", "\u0623\u0644\u0641"));
  if (n) parts.push(ar999(n));
  return parts.join(" \u0648");
}
function arAmount(v) {
  const t = Math.round((Number(v) || 0) * 100), sr = Math.floor(t / 100), h = t % 100;
  return arWords(sr) + " \u0631\u064A\u0627\u0644 \u0633\u0639\u0648\u062F\u064A" + (h ? " \u0648" + arWords(h) + " \u0647\u0644\u0644\u0629" : "") + " \u0641\u0642\u0637 \u0644\u0627 \u063A\u064A\u0631.";
}
var E1 = ["", "One", "Two", "Three", "Four", "Five", "Six", "Seven", "Eight", "Nine", "Ten", "Eleven", "Twelve", "Thirteen", "Fourteen", "Fifteen", "Sixteen", "Seventeen", "Eighteen", "Nineteen"];
var E10 = ["", "", "Twenty", "Thirty", "Forty", "Fifty", "Sixty", "Seventy", "Eighty", "Ninety"];
function en999(n) {
  const h = Math.floor(n / 100), r = n % 100, p = [];
  if (h) p.push(E1[h] + " hundred");
  if (r) p.push((h ? "and " : "") + (r < 20 ? E1[r] : E10[Math.floor(r / 10)] + (r % 10 ? "-" + E1[r % 10].toLowerCase() : "")));
  return p.join(" ");
}
function enWords(num2) {
  let n = Math.floor(Math.abs(Number(num2) || 0));
  if (n === 0) return "Zero";
  const p = [];
  for (const [d, w] of [[1e6, "million"], [1e3, "thousand"]]) {
    const q = Math.floor(n / d);
    if (q) {
      p.push(en999(q) + " " + w);
      n %= d;
    }
  }
  if (n) p.push(en999(n));
  const s = p.join(" ").replace(/\s+/g, " ").trim();
  return s.charAt(0).toUpperCase() + s.slice(1).toLowerCase();
}
function enAmount(v) {
  const t = Math.round((Number(v) || 0) * 100), sr = Math.floor(t / 100), h = t % 100;
  return enWords(sr) + " Saudi Riyal" + (h ? " and " + enWords(h).toLowerCase() + " halala" : "") + " Only.";
}
var pad = (n) => String(n).padStart(2, "0");
function when(iso) {
  const d = new Date(iso || Date.now());
  const z = new Date(d.getTime() + 3 * 36e5);
  return { date: `${z.getUTCFullYear()}-${pad(z.getUTCMonth() + 1)}-${pad(z.getUTCDate())}`, time: `${pad(z.getUTCHours())}:${pad(z.getUTCMinutes())}`, dmy: `${pad(z.getUTCDate())}-${pad(z.getUTCMonth() + 1)}-${z.getUTCFullYear()}` };
}
var isTax = (inv) => inv.type === "tax" || inv.type === "credit" && !!inv.tax;
var title = (inv) => inv.type === "credit" ? inv.tax ? ["\u0625\u0634\u0639\u0627\u0631 \u062F\u0627\u0626\u0646 (\u0645\u0631\u062A\u062C\u0639)", "Credit Note"] : ["\u0645\u0631\u062A\u062C\u0639", "Return"] : isTax(inv) ? inv.client?.vatNo ? ["\u0641\u0627\u062A\u0648\u0631\u0629 \u0636\u0631\u064A\u0628\u064A\u0629", "Tax Invoice"] : ["\u0641\u0627\u062A\u0648\u0631\u0629 \u0636\u0631\u064A\u0628\u064A\u0629 \u0645\u0628\u0633\u0637\u0629", "Simplified Tax Invoice"] : ["\u0641\u0627\u062A\u0648\u0631\u0629", "Invoice"];
var refBlock = (inv) => inv.type === "credit" && inv.ref ? `<div class="refb">\u21A9\uFE0F \u0645\u0631\u062A\u062C\u0639 \u0639\u0644\u0649 ${inv.ref.type === "tax" ? "\u0627\u0644\u0641\u0627\u062A\u0648\u0631\u0629 \u0627\u0644\u0636\u0631\u064A\u0628\u064A\u0629" : "\u0627\u0644\u0641\u0627\u062A\u0648\u0631\u0629"} \u0631\u0642\u0645 <b>${esc(inv.ref.number)}</b> \u0628\u062A\u0627\u0631\u064A\u062E ${when(inv.ref.at).date}${inv.reason ? ` \u2014 \u0627\u0644\u0633\u0628\u0628: ${esc(inv.reason)}` : ""}</div>` : "";
var REF_CSS = ".refb{margin:10px 18px 0;padding:8px 12px;border:1.5px dashed #dc2626;border-radius:8px;color:#991b1b;font-size:12.5px;background:#fef2f2}";
var sar = (n) => `${money(n)} \u0631.\u0633`;
var voidMark = (inv) => inv.status === "void" ? `<div class="void">\u0645\u0644\u063A\u0627\u0629${inv.voidReason ? " \u2014 " + esc(inv.voidReason) : ""}</div>` : "";
var stampImg = (inv, a) => inv.stamped ? `<img class="stamp" src="${esc(a.stamp)}" alt="\u062E\u062A\u0645 \u0627\u0644\u0645\u0624\u0633\u0633\u0629">` : "";
var qrImg = (a) => a.qr ? `<div class="qrw"><img class="qr" src="${a.qr}" alt="QR" title="\u0627\u0636\u063A\u0637 \u0644\u0644\u062A\u0643\u0628\u064A\u0631" onclick="this.classList.toggle('big')"><small>QR \u0647\u064A\u0626\u0629 \u0627\u0644\u0632\u0643\u0627\u0629</small></div>` : "";
var qr2Img = (a) => a.qr2 ? `<div class="qrw"><img class="qr" src="${a.qr2}" alt="\u062A\u0641\u0627\u0635\u064A\u0644 \u0627\u0644\u0641\u0627\u062A\u0648\u0631\u0629" title="\u0627\u0636\u063A\u0637 \u0644\u0644\u062A\u0643\u0628\u064A\u0631" onclick="this.classList.toggle('big')"><small>\u0627\u0645\u0633\u062D \u0644\u0639\u0631\u0636 \u0627\u0644\u062A\u0641\u0627\u0635\u064A\u0644</small></div>` : "";
var QR_CSS = ".qrw{display:inline-flex;flex-direction:column;align-items:center;gap:2px;background:#fff}.qrw small{font-size:9.5px;color:#475569}.qrs{display:flex;gap:7mm;align-items:flex-start;justify-content:center;flex-wrap:wrap}img.qr{image-rendering:pixelated;image-rendering:crisp-edges;background:#fff;min-width:36mm;max-width:none;height:auto;opacity:1!important;filter:none!important;cursor:zoom-in}img.qr.big{width:90mm!important;max-width:92vw!important;position:relative;z-index:20;cursor:zoom-out}@media print{img.qr.big{width:40mm!important}}";
var signImg = (inv, a) => inv.signed && a.signature ? `<div class="sgn"><img src="${esc(a.signature)}" alt="\u0627\u0644\u062A\u0648\u0642\u064A\u0639"><span>${esc(inv.company?.signer || "\u0627\u0644\u062A\u0648\u0642\u064A\u0639")}</span></div>` : "";
var receiverLine = (inv) => inv.hideReceiver ? "" : `<div class="rcv">\u0627\u0644\u0645\u0633\u062A\u0644\u0645: <b>${esc(inv.receiver || "..................")}</b></div>`;
var SIGN_CSS = ".sgn{display:inline-flex;flex-direction:column;align-items:center;font-size:12px}.sgn img{height:18mm;max-width:50mm;object-fit:contain}.rcv{font-size:13px}.marks{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;margin:10px 18px 0}";
var BASE_CSS = `*{box-sizing:border-box}body{margin:0;background:#eef1f6;font-family:Tajawal,'IBM Plex Sans Arabic','Noto Sans Arabic','Segoe UI',Tahoma,Arial,sans-serif;color:#1e293b;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.page{background:#fff;margin:16px auto;position:relative;overflow:hidden}.void{position:absolute;top:40%;left:-10%;right:-10%;text-align:center;transform:rotate(-18deg);font-size:64px;font-weight:900;color:rgba(220,38,38,.18);border:6px solid rgba(220,38,38,.18);padding:6px;z-index:5;pointer-events:none}
.bar{position:sticky;top:0;z-index:9;display:flex;gap:8px;justify-content:center;padding:10px;background:#0f172a}.bar button{font:inherit;font-weight:800;border:0;border-radius:10px;padding:9px 18px;cursor:pointer}
@media print{body{background:#fff}.bar{display:none}.page{margin:0;box-shadow:none}}`;
function official(inv, a) {
  const c = inv.company || {}, cl = inv.client || {}, T = inv.totals || {}, w = when(inv.at), tax = isTax(inv), [tAr, tEn] = title(inv);
  const cols = tax ? [["\u0645", "NO."], ["\u0627\u0644\u0635\u0646\u0641", "PRODUCT"], ["\u0627\u0644\u0648\u062D\u062F\u0629", "UNIT"], ["\u0627\u0644\u0643\u0645\u064A\u0629", "QTY"], ["\u0627\u0644\u0633\u0639\u0631", "PRICE"], ["\u0625\u062C\u0645\u0627\u0644\u064A", "TOTAL"], ["\u0625\u062C\u0645\u0627\u0644\u064A \u0628\u0639\u062F \u0627\u0644\u062E\u0635\u0645", "TOTAL AFTER DISCOUNT"], [`\u0627\u0644\u0636\u0631\u064A\u0628\u0629`, `VAT ${inv.vatRate}%`], ["\u0627\u0644\u0635\u0627\u0641\u064A", "NET."]] : [["\u0645", "NO."], ["\u0627\u0644\u0628\u0646\u062F", "ITEM"], ["\u0627\u0644\u0648\u062D\u062F\u0629", "UNIT"], ["\u0627\u0644\u0643\u0645\u064A\u0629", "QTY"], ["\u0627\u0644\u0633\u0639\u0631", "PRICE"], ["\u0627\u0644\u062E\u0635\u0645", "DISCOUNT"], ["\u0627\u0644\u0625\u062C\u0645\u0627\u0644\u064A", "TOTAL"]];
  const row = (r) => tax ? [r.no, esc(r.name), esc(r.unit), r.qty, money(r.price), money(r.total), money(r.afterDiscount), money(r.vat), money(r.net)] : [r.no, esc(r.name), esc(r.unit), r.qty, money(r.price), money(r.discount), money(r.net)];
  const cell = (ar, en, v) => `<div class="f"><div class="k">${ar}${en ? ` / <span>${en}</span>` : ""}</div><div class="v">${v || "--"}</div></div>`;
  const addr = tax && [cl.city, cl.district, cl.province, cl.zip, cl.street, cl.building, cl.addNo].some(Boolean);
  return `<style>@page{size:A4;margin:0}.page{width:210mm;min-height:297mm;padding:0 0 14mm}.top{display:flex;align-items:stretch;background:#f1f4fb}
.logo{width:34%;display:flex;align-items:center;justify-content:flex-start;padding:10px 18px}.logo .ring{width:118px;height:118px;border-radius:50%;background:#fff;display:flex;align-items:center;justify-content:center;box-shadow:0 0 0 1px #e2e8f0}.logo img{width:92px}
.co{flex:1;text-align:center;padding:16px 6px;line-height:1.5}.co b{font-size:17px;display:block}.co small{font-size:13px;display:block;color:#1e293b;font-weight:700}.co .city{font-size:17px;margin-top:8px}
.tb{width:36%;background:#3f6ae0;color:#fff;padding:12px 16px;display:grid;grid-template-columns:1fr 1fr;gap:6px 10px;align-content:start;font-size:12.5px}.tb h1{grid-column:1/-1;margin:0 0 4px;text-align:center;font-size:17px}.tb .v{font-size:14px;font-weight:700;text-decoration:underline}
.grid{display:grid;grid-template-columns:2.2fr 1fr 1.2fr 1fr .8fr;border-bottom:1px solid #cbd5e1;margin:10px 18px 0}.f{padding:6px 8px;border-left:1px solid #cbd5e1;font-size:11.5px}.f:last-child{border-left:0}.f .k{color:#334155}.f .k span{color:#64748b}.f .v{font-weight:800;font-size:12.5px;margin-top:2px}
.addr{display:grid;grid-template-columns:repeat(4,1fr);gap:2px 12px;margin:0 18px;padding:8px;border-bottom:1px solid #cbd5e1;font-size:11.5px}.addr span{color:#64748b}
.tbl{width:calc(100% - 36px);margin:14px 18px 0;border-collapse:collapse;font-size:11.5px}.tbl th{background:#dfe6fb;color:#2f56c9;padding:7px 4px;font-weight:800}.tbl th small{display:block;font-size:9.5px}.tbl td{padding:7px 4px;text-align:center;border-bottom:1px solid #e2e8f0}.tbl td:nth-child(2){text-align:right}.tbl{border-bottom:2px solid #3f6ae0}
.sum{display:flex;gap:18px;margin:12px 18px 0;align-items:flex-start}.tot{flex:1;border-collapse:collapse;font-size:12.5px}.tot td{padding:8px 6px;border-bottom:1px solid #e2e8f0;font-weight:700}.tot td.e{direction:ltr;text-align:left;color:#334155}.tot tr.n td{font-size:14px;color:#2f56c9}
.qrbox{width:${a.qr && a.qr2 ? 94 : 48}mm;padding:6px;border:1px solid #e2e8f0}.qrbox .qr{width:${a.qr && a.qr2 ? 40 : 42}mm;display:block}${QR_CSS}
.words{display:flex;justify-content:space-between;gap:12px;margin:16px 18px 0;padding:12px;background:#eef1f6;font-size:12.5px;font-weight:700}.words .e{direction:ltr}
.extra{margin:10px 18px 0;font-size:12px;display:flex;gap:24px;flex-wrap:wrap}.extra b{color:#2f56c9}
.stamp{display:block;width:52mm;opacity:.92}${SIGN_CSS}${REF_CSS}.foot{position:absolute;bottom:6mm;left:18px;right:18px;border-top:1px solid #cbd5e1;padding-top:6px;display:flex;justify-content:space-between;font-size:11px;color:#475569}</style>
<div class="page">${voidMark(inv)}
<div class="top"><div class="tb"><h1>${tAr} / ${tEn}</h1>
<div>\u0627\u0644\u062A\u0627\u0631\u064A\u062E / Date</div><div>${tax ? "\u0627\u0644\u0631\u0642\u0645 \u0627\u0644\u0636\u0631\u064A\u0628\u064A / VAT No" : "\u0631\u0642\u0645 \u0627\u0644\u0641\u0627\u062A\u0648\u0631\u0629 / No"}</div><div class="v">${w.date}</div><div class="v">${tax ? esc(c.vatNo) : inv.number}</div>
<div>\u0627\u0644\u0648\u0642\u062A / Time</div><div>\u0631\u0642\u0645 \u0627\u0644\u0633\u062C\u0644 \u0627\u0644\u062A\u062C\u0627\u0631\u064A / CR</div><div class="v">${w.time}</div><div class="v">${esc(c.crNo)}</div></div>
<div class="co"><b>${esc(c.nameAr)}</b><small>${esc(c.nameEn)}</small><div class="city">${esc(c.cityLine)}</div></div>
<div class="logo"><div class="ring"><img src="${esc(a.logo)}" alt=""></div></div></div>
<div class="grid">${cell("\u0627\u0633\u0645 \u0627\u0644\u0639\u0645\u064A\u0644", "Client Name", esc(cl.name))}${cell("\u0631\u0642\u0645 \u0627\u0644\u0639\u0645\u064A\u0644", "Client Number", esc(cl.number))}${cell("\u0627\u0644\u0631\u0642\u0645 \u0627\u0644\u0636\u0631\u064A\u0628\u064A", "Vat No", esc(cl.vatNo))}${cell("\u0631\u0642\u0645 \u0627\u0644\u0641\u0627\u062A\u0648\u0631\u0629", "Invoice No", inv.number)}${cell("\u0646\u0648\u0639", "Type", esc(PAYS[inv.pay] || "\u0646\u0642\u062F\u064A"))}</div>
${addr ? `<div class="addr"><div><span>\u0627\u0644\u0645\u062F\u064A\u0646\u0629 / City:</span> ${esc(cl.city)}</div><div><span>\u0627\u0644\u062D\u064A / District:</span> ${esc(cl.district)}</div><div><span>\u0627\u0644\u0645\u0646\u0637\u0642\u0629 / Province:</span> ${esc(cl.province)}</div><div><span>\u0627\u0644\u0631\u0645\u0632 \u0627\u0644\u0628\u0631\u064A\u062F\u064A / Zip:</span> ${esc(cl.zip)}</div><div><span>\u0627\u0644\u0634\u0627\u0631\u0639 / Street:</span> ${esc(cl.street)}</div><div><span>\u0631\u0642\u0645 \u0627\u0644\u0645\u0628\u0646\u0649 / B. No:</span> ${esc(cl.building)}</div><div><span>\u0627\u0644\u0631\u0642\u0645 \u0627\u0644\u0625\u0636\u0627\u0641\u064A / Add. No:</span> ${esc(cl.addNo)}</div><div><span>\u0627\u0644\u0647\u0627\u062A\u0641 / Phone:</span> ${esc(cl.phone)}</div></div>` : `<div class="addr" style="grid-template-columns:1fr"><div><span>\u0631\u0642\u0645 \u0647\u0627\u062A\u0641 \u0627\u0644\u0639\u0645\u064A\u0644 / Client Phone:</span> ${esc(cl.phone) || "--"}</div></div>`}
${refBlock(inv)}<table class="tbl"><thead><tr>${cols.map(([ar, en]) => `<th>${ar}<small>${en}</small></th>`).join("")}</tr></thead><tbody>${(inv.rows || []).map((r) => `<tr>${row(r).map((v) => `<td>${v}</td>`).join("")}</tr>`).join("")}</tbody></table>
<div class="sum"><table class="tot">
${tax ? `<tr><td>\u0625\u062C\u0645\u0627\u0644\u064A \u0627\u0644\u0641\u0627\u062A\u0648\u0631\u0629 \u0642\u0628\u0644 \u0627\u0644\u0636\u0631\u064A\u0628\u0629</td><td>${sar(T.afterDiscount)}</td><td class="e">Invoice Total Before Tax</td></tr><tr><td>\u0627\u0644\u0636\u0631\u064A\u0628\u0629 ${inv.vatRate}%</td><td>${sar(T.vat)}</td><td class="e">Total VAT ${inv.vatRate}%</td></tr>` : T.discount ? `<tr><td>\u0627\u0644\u0625\u062C\u0645\u0627\u0644\u064A \u0642\u0628\u0644 \u0627\u0644\u062E\u0635\u0645</td><td>${sar(T.total)}</td><td class="e">Total</td></tr><tr><td>\u0627\u0644\u062E\u0635\u0645</td><td>${sar(T.discount)}</td><td class="e">Discount</td></tr>` : ""}
<tr class="n"><td>${tax ? "\u0627\u062C\u0645\u0627\u0644\u064A \u0627\u0644\u0641\u0627\u062A\u0648\u0631\u0629 \u0628\u0639\u062F \u0627\u0644\u0636\u0631\u064A\u0628\u0629" : "\u0625\u062C\u0645\u0627\u0644\u064A \u0627\u0644\u0641\u0627\u062A\u0648\u0631\u0629"}</td><td>${sar(T.net)}</td><td class="e">${tax ? "Invoice Net After Tax" : "Invoice Total"}</td></tr></table>${tax || a.qr2 ? `<div class="qrbox"><div class="qrs">${tax ? qrImg(a) : ""}${qr2Img(a)}</div></div>` : ""}</div>
<div class="words"><span>${esc(arAmount(T.net))}</span><span class="e">${esc(enAmount(T.net))}</span></div>
<div class="extra">${inv.tech?.name ? `<span><b>\u0627\u0644\u0641\u0646\u064A \u0627\u0644\u0645\u0646\u0641\u0630:</b> ${esc(inv.tech.name)}</span>` : ""}${inv.note ? `<span><b>\u0645\u0644\u0627\u062D\u0638\u0627\u062A:</b> ${esc(inv.note)}</span>` : ""}</div>
<div class="marks">${receiverLine(inv)}${signImg(inv, a)}${stampImg(inv, a)}</div>
<div class="foot"><span>\u062A\u0627\u0631\u064A\u062E \u0627\u0644\u0637\u0628\u0627\u0639\u0629: ${when().dmy} &nbsp; \u0648\u0642\u062A \u0627\u0644\u0637\u0628\u0627\u0639\u0629: ${when().time}</span><span>1/1</span><span>${esc((c.phones || []).join(" \u2014 "))}</span></div></div>`;
}
function classic(inv, a) {
  const c = inv.company || {}, cl = inv.client || {}, T = inv.totals || {}, w = when(inv.at), tax = isTax(inv), [tAr] = title(inv);
  const dots = (v) => `<span class="dv">${v ? esc(v) : ""}</span>`;
  const what = (inv.rows || []).map((r) => r.name + (r.qty > 1 ? " \xD7 " + r.qty : "")).join(" \u2014 ");
  const pay = (k) => `<span class="pm${inv.pay === k ? " on" : ""}">${PAYS[k]}</span>`;
  return `<style>.page{width:210mm;min-height:148mm;padding:12mm 16mm 10mm;font-size:14px}.hd{display:flex;justify-content:space-between;align-items:center}.hd .co{line-height:1.7}.hd .co b{font-size:21px;display:block}.hd .co .l2{font-size:19px}.hd .co .cr{font-size:18px;font-weight:800}.hd img{width:150px}
.tt{text-align:center;margin:6px 0 10px}.tt span{display:inline-block;border:2px solid #0f172a;border-radius:10px;padding:3px 22px;font-weight:900;font-size:17px}
.ln{display:flex;gap:10px;align-items:baseline;margin:9px 0}.ln .k{white-space:nowrap;color:#334155}.dv{flex:1;border-bottom:1.5px dotted #64748b;font-weight:800;min-height:20px;padding:0 6px}
.pms{display:flex;gap:16px;align-items:center}.pm{padding:1px 8px;border-radius:4px}.pm.on{background:#fde047;font-weight:900}
.items{width:100%;border-collapse:collapse;margin:8px 0 4px;font-size:13px}.items th{background:#f1f5f9;padding:6px;border:1px solid #cbd5e1}.items td{padding:6px;border:1px solid #cbd5e1;text-align:center}.items td:nth-child(2){text-align:right}
.row2{display:flex;gap:26px;align-items:center;margin:10px 0}.box{border:2px solid #0f172a;border-radius:10px;padding:3px 18px;font-weight:900;font-size:17px}
.warn{font-weight:900;font-size:16px;margin:10px 0 4px}.sig{display:flex;justify-content:space-between;align-items:flex-end;margin-top:6px}.sig .s{width:36%}
.stamp{width:42mm;opacity:.9}.qr{width:40mm}${SIGN_CSS}${REF_CSS}${QR_CSS}.ft{border-top:2px solid #0f172a;margin-top:12px;padding-top:6px;display:flex;justify-content:space-between;font-size:16px;font-weight:700}.ft .ph{direction:ltr}
.vt{font-size:13px;margin:4px 0;display:flex;gap:18px;flex-wrap:wrap}.vt b{font-weight:900}</style>
<div class="page">${voidMark(inv)}
<div class="hd"><div class="co"><b>${esc(c.nameAr)}</b>${tax ? `<div class="l2">\u0627\u0644\u0631\u0642\u0645 \u0627\u0644\u0636\u0631\u064A\u0628\u064A: ${esc(c.vatNo)}</div>` : ""}<div class="cr">\u0627\u0644\u0633\u062C\u0644 \u0627\u0644\u062A\u062C\u0627\u0631\u064A: ${esc(c.crNo)}</div></div><img src="${esc(a.logo)}" alt=""></div>
<div class="tt"><span>${tAr} \u0631\u0642\u0645 ${inv.number}</span></div>${refBlock(inv)}
<div class="ln"><span class="k">\u0627\u0644\u062A\u0627\u0631\u064A\u062E:</span>${dots(w.date + "  " + w.time)}<span class="k">\u0631\u0642\u0645 \u0627\u0644\u0641\u0627\u062A\u0648\u0631\u0629:</span>${dots(inv.number)}</div>
<div class="ln"><span class="k">\u0648\u0635\u0644\u0646\u0627 \u0645\u0646 \u0627\u0644\u0633\u0627\u062F\u0629:</span>${dots(cl.name + (cl.vatNo ? " \u2014 \u0627\u0644\u0631\u0642\u0645 \u0627\u0644\u0636\u0631\u064A\u0628\u064A " + cl.vatNo : ""))}</div>
<div class="ln"><span class="k">\u0645\u0628\u0644\u063A \u0648\u0642\u062F\u0631\u0647:</span>${dots("#" + arAmount(T.net) + "#")}</div>
<div class="ln pms">${pay("cash")}${pay("cheque")}${pay("transfer")}${pay("card")}${inv.pay === "credit" ? pay("credit") : ""}</div>
<div class="ln"><span class="k">\u0648\u0630\u0644\u0643 \u0645\u0642\u0627\u0628\u0644:</span>${dots(what)}</div>
${(inv.rows || []).length > 1 || tax ? `<table class="items"><thead><tr><th>\u0645</th><th>\u0627\u0644\u0628\u0646\u062F</th><th>\u0627\u0644\u0639\u062F\u062F</th><th>\u0627\u0644\u0633\u0639\u0631</th>${tax ? "<th>\u0627\u0644\u0636\u0631\u064A\u0628\u0629</th>" : ""}<th>\u0627\u0644\u0625\u062C\u0645\u0627\u0644\u064A</th></tr></thead><tbody>${(inv.rows || []).map((r) => `<tr><td>${r.no}</td><td>${esc(r.name)}</td><td>${r.qty}</td><td>${money(r.price)}</td>${tax ? `<td>${money(r.vat)}</td>` : ""}<td>${money(r.net)}</td></tr>`).join("")}</tbody></table>` : ""}
${tax ? `<div class="vt"><span>\u0627\u0644\u0625\u062C\u0645\u0627\u0644\u064A \u0642\u0628\u0644 \u0627\u0644\u0636\u0631\u064A\u0628\u0629: <b>${sar(T.afterDiscount)}</b></span><span>\u0627\u0644\u0636\u0631\u064A\u0628\u0629 ${inv.vatRate}%: <b>${sar(T.vat)}</b></span></div>` : ""}
<div class="row2"><span>\u0625\u062C\u0645\u0627\u0644\u064A \u0627\u0644\u0645\u0628\u0644\u063A</span><span class="box">#${money(T.net)}#</span>${inv.tech?.name ? `<span>\u0627\u0644\u0641\u0646\u064A \u0627\u0644\u0645\u0646\u0641\u0630: <b>${esc(inv.tech.name)}</b></span>` : ""}</div>
${inv.note ? `<div class="ln"><span class="k">\u0645\u0644\u0627\u062D\u0638\u0627\u062A:</span>${dots(inv.note)}</div>` : ""}
<div class="warn">${esc(c.note || "\u0623\u064A \u0633\u0646\u062F \u0644\u0627 \u064A\u062D\u0645\u0644 \u062E\u062A\u0645 \u0627\u0644\u0645\u0624\u0633\u0633\u0629 \u064A\u0639\u062A\u0628\u0631 \u0644\u0627\u063A\u064A")}</div>
<div class="sig"><div class="s">\u0627\u0644\u0645\u062D\u0627\u0633\u0628: ..................</div><div class="qrs">${tax ? qrImg(a) : ""}${qr2Img(a)}</div>${signImg(inv, a)}${stampImg(inv, a)}${inv.hideReceiver ? '<div class="s"></div>' : `<div class="s">\u0627\u0644\u0645\u0633\u062A\u0644\u0645: ${esc(inv.receiver || "..................")}</div>`}</div>
<div class="ft"><span>${esc(c.address)}</span><span class="ph">${(c.phones || []).map((p) => "\u{1F4F1} " + esc(p)).join("  ")}</span></div></div>`;
}
function modern(inv, a) {
  const c = inv.company || {}, cl = inv.client || {}, T = inv.totals || {}, w = when(inv.at), tax = isTax(inv), [tAr, tEn] = title(inv);
  return `<style>@page{size:A4;margin:0}.page{width:210mm;min-height:297mm;padding:14mm 14mm 16mm}.hd{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:4px solid #e8423f;padding-bottom:10px}
.hd img{width:120px}.hd .co b{font-size:18px;display:block}.hd .co div{font-size:12px;color:#475569;line-height:1.7}.badge{text-align:left}.badge h1{margin:0;font-size:26px;color:#e8423f;font-weight:900}.badge small{display:block;color:#64748b;letter-spacing:2px}
.meta{display:grid;grid-template-columns:repeat(4,1fr);gap:10px;margin:14px 0}.m{background:#f8fafc;border-radius:10px;padding:8px 10px}.m span{display:block;font-size:11px;color:#64748b}.m b{font-size:14px}
.to{display:flex;gap:12px}.to .card{flex:1;border:1px solid #e2e8f0;border-radius:12px;padding:10px 12px;font-size:13px;line-height:1.8}.to .card h3{margin:0 0 4px;font-size:12px;color:#e8423f}
table{width:100%;border-collapse:collapse;margin-top:14px;font-size:12.5px}th{background:#1e293b;color:#fff;padding:8px 6px;font-weight:700}th:first-child{border-radius:0 8px 0 0}th:last-child{border-radius:8px 0 0 0}td{padding:8px 6px;border-bottom:1px solid #eef2f7;text-align:center}td:nth-child(2){text-align:right;font-weight:700}tbody tr:nth-child(even){background:#fafbfd}
.bot{display:flex;justify-content:space-between;gap:16px;margin-top:14px;align-items:flex-start}.tot{width:46%}.tot div{display:flex;justify-content:space-between;padding:7px 10px;font-size:13px}.tot .n{background:#e8423f;color:#fff;border-radius:10px;font-size:16px;font-weight:900}
.wd{margin-top:12px;font-size:13px;font-weight:700;color:#334155}.wd span{display:block;direction:ltr;text-align:left;color:#64748b;font-weight:600}.side{display:flex;flex-direction:column;align-items:center;gap:6px}.qr{width:40mm}.stamp{width:44mm;opacity:.9}${SIGN_CSS}${REF_CSS}${QR_CSS}
.ft{position:absolute;bottom:8mm;left:14mm;right:14mm;display:flex;justify-content:space-between;font-size:11px;color:#64748b;border-top:1px solid #e2e8f0;padding-top:6px}</style>
<div class="page">${voidMark(inv)}
<div class="hd"><div class="co"><b>${esc(c.nameAr)}</b><div>${esc(c.nameEn)}</div><div>${tax ? "\u0627\u0644\u0631\u0642\u0645 \u0627\u0644\u0636\u0631\u064A\u0628\u064A: " + esc(c.vatNo) + " \xB7 " : ""}\u0627\u0644\u0633\u062C\u0644 \u0627\u0644\u062A\u062C\u0627\u0631\u064A: ${esc(c.crNo)}</div><div>${esc(c.cityLine)}</div></div>
<img src="${esc(a.logo)}" alt=""><div class="badge"><h1>${tAr}</h1><small>${tEn.toUpperCase()}</small></div></div>
<div class="meta"><div class="m"><span>\u0631\u0642\u0645 \u0627\u0644\u0641\u0627\u062A\u0648\u0631\u0629</span><b>#${inv.number}</b></div><div class="m"><span>\u0627\u0644\u062A\u0627\u0631\u064A\u062E</span><b>${w.date}</b></div><div class="m"><span>\u0627\u0644\u0648\u0642\u062A</span><b>${w.time}</b></div><div class="m"><span>\u0637\u0631\u064A\u0642\u0629 \u0627\u0644\u062F\u0641\u0639</span><b>${esc(PAYS[inv.pay] || "\u0646\u0642\u062F\u064A")}</b></div></div>
${refBlock(inv)}<div class="to"><div class="card"><h3>\u0627\u0644\u0639\u0645\u064A\u0644</h3><b>${esc(cl.name)}</b>${cl.phone ? `<br>\u{1F4DE} ${esc(cl.phone)}` : ""}${cl.vatNo ? `<br>\u0627\u0644\u0631\u0642\u0645 \u0627\u0644\u0636\u0631\u064A\u0628\u064A: ${esc(cl.vatNo)}` : ""}${[cl.street, cl.district, cl.city].some(Boolean) ? `<br>${esc([cl.building, cl.street, cl.district, cl.city, cl.zip].filter(Boolean).join("\u060C "))}` : ""}</div>
${inv.tech?.name || inv.note ? `<div class="card"><h3>\u0627\u0644\u062A\u0646\u0641\u064A\u0630</h3>${inv.tech?.name ? `\u0627\u0644\u0641\u0646\u064A \u0627\u0644\u0645\u0646\u0641\u0630: <b>${esc(inv.tech.name)}</b>` : ""}${inv.note ? `<br>${esc(inv.note)}` : ""}</div>` : ""}</div>
<table><thead><tr><th>#</th><th>\u0627\u0644\u0628\u0646\u062F</th><th>\u0627\u0644\u0648\u062D\u062F\u0629</th><th>\u0627\u0644\u0643\u0645\u064A\u0629</th><th>\u0627\u0644\u0633\u0639\u0631</th>${tax ? "<th>\u0642\u0628\u0644 \u0627\u0644\u0636\u0631\u064A\u0628\u0629</th><th>\u0627\u0644\u0636\u0631\u064A\u0628\u0629</th>" : "<th>\u0627\u0644\u062E\u0635\u0645</th>"}<th>\u0627\u0644\u0625\u062C\u0645\u0627\u0644\u064A</th></tr></thead>
<tbody>${(inv.rows || []).map((r) => `<tr><td>${r.no}</td><td>${esc(r.name)}${r.code ? ` <small style="color:#94a3b8">(${esc(r.code)})</small>` : ""}</td><td>${esc(r.unit)}</td><td>${r.qty}</td><td>${money(r.price)}</td>${tax ? `<td>${money(r.afterDiscount)}</td><td>${money(r.vat)}</td>` : `<td>${money(r.discount)}</td>`}<td>${money(r.net)}</td></tr>`).join("")}</tbody></table>
<div class="bot"><div class="side"><div class="qrs">${tax ? qrImg(a) : ""}${qr2Img(a)}</div>${stampImg(inv, a)}${signImg(inv, a)}${receiverLine(inv)}</div><div class="tot">
${tax ? `<div><span>\u0627\u0644\u0625\u062C\u0645\u0627\u0644\u064A \u0642\u0628\u0644 \u0627\u0644\u0636\u0631\u064A\u0628\u0629</span><b>${sar(T.afterDiscount)}</b></div><div><span>\u0636\u0631\u064A\u0628\u0629 \u0627\u0644\u0642\u064A\u0645\u0629 \u0627\u0644\u0645\u0636\u0627\u0641\u0629 ${inv.vatRate}%</span><b>${sar(T.vat)}</b></div>` : T.discount ? `<div><span>\u0627\u0644\u062E\u0635\u0645</span><b>${sar(T.discount)}</b></div>` : ""}
<div class="n"><span>\u0627\u0644\u0625\u062C\u0645\u0627\u0644\u064A${tax ? " \u0634\u0627\u0645\u0644 \u0627\u0644\u0636\u0631\u064A\u0628\u0629" : ""}</span><span>${sar(T.net)}</span></div>
<div class="wd">${esc(arAmount(T.net))}<span>${esc(enAmount(T.net))}</span></div></div></div>
<div class="ft"><span>${esc(c.address)}</span><span>${esc((c.phones || []).join(" \u2014 "))}</span><span>${esc(c.note || "")}</span></div></div>`;
}
function thermal(inv, a) {
  const c = inv.company || {}, cl = inv.client || {}, T = inv.totals || {}, w = when(inv.at), tax = isTax(inv), [tAr] = title(inv);
  return `<style>@page{size:80mm auto;margin:3mm}.page{width:74mm;padding:4mm 2mm;font-size:12px;line-height:1.5}.c{text-align:center}.page img.lg{width:38mm}.hr{border-top:1px dashed #0f172a;margin:6px 0}
.r{display:flex;justify-content:space-between;gap:6px}.it{margin:4px 0}.it b{display:block}.big{font-size:15px;font-weight:900}.qr{width:34mm;display:block;margin:6px auto}.stamp{width:34mm;display:block;margin:6px auto;opacity:.9}${SIGN_CSS}${REF_CSS}${QR_CSS}.refb{margin:6px 0}.qrs{flex-direction:column;align-items:center;gap:6mm}.qrs .qr{width:44mm;margin:4px auto}</style>
<div class="page">${voidMark(inv)}<div class="c"><img class="lg" src="${esc(a.logo)}" alt=""><div><b>${esc(c.nameAr)}</b></div>${tax ? `<div>\u0627\u0644\u0631\u0642\u0645 \u0627\u0644\u0636\u0631\u064A\u0628\u064A: ${esc(c.vatNo)}</div>` : ""}<div>\u0627\u0644\u0633\u062C\u0644 \u0627\u0644\u062A\u062C\u0627\u0631\u064A: ${esc(c.crNo)}</div><div class="big">${tAr}</div></div>
${refBlock(inv)}<div class="hr"></div><div class="r"><span>\u0631\u0642\u0645: ${inv.number}</span><span>${w.date} ${w.time}</span></div><div>\u0627\u0644\u0639\u0645\u064A\u0644: <b>${esc(cl.name)}</b></div>${cl.vatNo ? `<div>\u0636.\u0639: ${esc(cl.vatNo)}</div>` : ""}${inv.tech?.name ? `<div>\u0627\u0644\u0641\u0646\u064A: ${esc(inv.tech.name)}</div>` : ""}
<div class="hr"></div>${(inv.rows || []).map((r) => `<div class="it"><b>${esc(r.name)}</b><div class="r"><span>${r.qty} \xD7 ${money(r.price)}</span><span>${money(r.net)}</span></div></div>`).join("")}
<div class="hr"></div>${tax ? `<div class="r"><span>\u0642\u0628\u0644 \u0627\u0644\u0636\u0631\u064A\u0628\u0629</span><span>${money(T.afterDiscount)}</span></div><div class="r"><span>\u0627\u0644\u0636\u0631\u064A\u0628\u0629 ${inv.vatRate}%</span><span>${money(T.vat)}</span></div>` : ""}
<div class="r big"><span>\u0627\u0644\u0625\u062C\u0645\u0627\u0644\u064A</span><span>${sar(T.net)}</span></div><div class="c" style="font-size:11px">${esc(arAmount(T.net))}</div>
<div class="qrs">${tax ? qrImg(a) : ""}${qr2Img(a)}</div>${stampImg(inv, a)}<div class="c">${signImg(inv, a)}${receiverLine(inv)}</div><div class="hr"></div><div class="c">${esc((c.phones || []).join(" \u2014 "))}<br>${esc(c.address)}</div></div>`;
}
var RENDER = { official, classic, modern, thermal };
function assetUrls(inv) {
  const base = typeof import.meta !== "undefined" && define_import_meta_env_default && define_import_meta_env_default.BASE_URL || "/";
  const abs = (u) => {
    try {
      return new URL(u, typeof location !== "undefined" ? location.href : "http://x/").href;
    } catch {
      return u;
    }
  };
  return { logo: abs(inv.company?.logo || base + "invoice/logo.png"), stamp: abs(inv.company?.stamp || base + "invoice/stamp.png"), signature: inv.company?.signature ? abs(inv.company.signature) : "" };
}
function invoiceHtml(inv, a, { bar = true } = {}) {
  const tpl = RENDER[inv.template] ? inv.template : inv.type === "tax" ? "official" : "classic";
  const [tAr] = title(inv);
  return `<!doctype html><html dir="rtl" lang="ar"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>${tAr} ${inv.number || ""}</title>
<style>${BASE_CSS}</style></head><body>${bar ? `<div class="bar"><button onclick="print()" style="background:#22c55e;color:#04120a">\u{1F5A8} \u0637\u0628\u0627\u0639\u0629 / \u062D\u0641\u0638 PDF</button><button onclick="close()" style="background:#334155;color:#fff">\u0625\u063A\u0644\u0627\u0642</button></div>` : ""}${RENDER[tpl](inv, a)}</body></html>`;
}
async function qrData(text) {
  if (!text) return "";
  try {
    const QR = (await Promise.resolve().then(() => __toESM(require_lib()))).default;
    return await QR.toDataURL(text, { margin: 4, scale: 10, errorCorrectionLevel: "M", color: { dark: "#000000", light: "#ffffff" } });
  } catch {
    return "";
  }
}
async function invoiceAssets(inv) {
  return { ...assetUrls(inv), qr: isTax(inv) ? await qrData(inv.qr) : "", qr2: inv.viewUrl ? await qrData(inv.viewUrl) : "" };
}

// src/quote.js
init_define_import_meta_env();
var esc2 = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);
var br = (s) => esc2(s).replace(/\n/g, "<br>");
var dmy = (iso) => {
  const m = String(iso || "").match(/^(\d{4})-(\d{2})-(\d{2})/);
  return m ? `${m[3]}-${m[2]}-${m[1]}` : "";
};
var QSTATUS = { draft: ["\u0645\u0633\u0648\u062F\u0629", "Draft"], approved: ["\u0645\u0639\u062A\u0645\u062F", "Approved"], sent: ["\u0645\u0631\u0633\u0644", "Sent"], accepted: ["\u0645\u0642\u0628\u0648\u0644", "Accepted"], rejected: ["\u0645\u0631\u0641\u0648\u0636", "Rejected"] };
function quoteAssets(q) {
  const base = typeof import.meta !== "undefined" && define_import_meta_env_default && define_import_meta_env_default.BASE_URL || "/";
  const abs = (u) => {
    try {
      return new URL(u, typeof location !== "undefined" ? location.href : "http://x/").href;
    } catch {
      return u;
    }
  };
  const c = q.company || {};
  const ownFooter = c.branchFooter || c.footer;
  const textFooter = !ownFooter && c.branchId && c.branchId !== "mkk";
  return {
    textFooter,
    header: abs(c.header || base + "quote/header.png"),
    footer: textFooter ? "" : abs(ownFooter || base + "quote/footer.png"),
    title: abs(c.title || base + "quote/title.png"),
    stamp: abs(c.stamp || base + "invoice/stamp.png"),
    signature: c.signature ? abs(c.signature) : ""
  };
}
function quoteHtml(q, a, { bar = true } = {}) {
  const cl = q.client || {}, T = q.totals || {}, st = QSTATUS[q.status === "draft" ? "approved" : q.status] || QSTATUS.approved, c = q.company || {};
  const draft = (q.status || "draft") === "draft";
  const tr = (ar, v, en) => `<tr><td class="k">${ar}</td><td class="v">${v}</td><td class="e">${en}</td></tr>`;
  const addr = [cl.building, cl.street, cl.district, cl.city, cl.zip].filter(Boolean).join("\u060C ");
  const terms = (q.terms || []).map((t) => {
    const m = String(t).match(/^([^:：]{2,30})\s*[:：]\s*(.*)$/s);
    return m ? `<li><b>${esc2(m[1])} :</b> ${br(m[2])}</li>` : `<li>${br(t)}</li>`;
  }).join("");
  return `<!doctype html><html dir="rtl" lang="ar"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>${esc2(q.number || "\u0639\u0631\u0636 \u0633\u0639\u0631")}</title>
<style>*{box-sizing:border-box}body{margin:0;background:#eef1f6;font-family:'Times New Roman',Tajawal,'Noto Naskh Arabic',Tahoma,serif;color:#111;-webkit-print-color-adjust:exact;print-color-adjust:exact}
@page{size:A4;margin:0}.page{width:210mm;min-height:297mm;margin:16px auto;background:#fff;padding:7mm 10mm 24mm;position:relative}.hdr{width:100%;display:block}.ttl{display:flex;justify-content:flex-start;margin:3mm 0 3mm}.ttl img{height:15mm}
.meta{display:flex;gap:6mm;align-items:flex-start}.meta table{border-collapse:collapse;font-size:12px;flex:1}.meta td{border:1px solid #9ca3af;padding:4px 6px;text-align:center}.meta td.e{direction:ltr}
.dn{font-size:11px;margin:2px 0 3mm}.cd{width:100%;border-collapse:collapse;font-size:12.5px}.cd td{border:1px solid #9ca3af;padding:4px 8px}.cd .hd{background:#f3f4f6;font-weight:800}.cd td.k{width:18%}.cd td.e{width:18%;direction:ltr;text-align:left}.cd td.v{text-align:center}
.it{width:100%;border-collapse:collapse;font-size:12.5px}.it th{background:#f3f4f6;border:1px solid #9ca3af;padding:6px 4px;font-weight:800}.it th small{display:block;font-weight:600}.it td{border:1px solid #9ca3af;padding:5px 5px;text-align:center;vertical-align:top}.it td.n{text-align:center}.it td.n .sp{font-size:11px;color:#374151;margin-top:3px;line-height:1.5}
.tt{width:100%;border-collapse:collapse;font-size:12.5px}.tt td{border:1px solid #9ca3af;padding:4px 7px;text-align:center}.tt td.e{direction:ltr}
.trm{margin-top:3mm;font-size:12.5px}.trm h3{margin:0 0 2mm;font-size:14px;text-decoration:underline}.trm ul{margin:0;padding:0 6mm 0 0;list-style:none}.trm li{margin:1mm 0}
.xn{font-weight:700;text-decoration:underline;margin:3mm 0;font-size:13px}.bk{font-size:12.5px;margin-top:2mm}.bk div{margin:1mm 0}.bk b{direction:ltr;display:inline-block}
.intro{font-size:13px;margin:0 0 4mm;line-height:1.8}.ft{position:absolute;left:10mm;right:10mm;bottom:6mm}.ft img{width:100%;display:block}
.sg{display:flex;justify-content:space-between;align-items:flex-end;margin-top:2mm;page-break-inside:avoid}.sg .p{font-size:12px;text-align:center}.sg img.st{width:30mm;opacity:.9}.sg img.si{height:16mm}
.wd{font-size:12px;margin-top:2mm;font-weight:700}.wm{position:absolute;top:42%;left:0;right:0;text-align:center;font-size:90px;font-weight:900;color:rgba(148,163,184,.16);transform:rotate(-18deg);pointer-events:none}
.bar{position:sticky;top:0;z-index:9;display:flex;gap:8px;justify-content:center;padding:10px;background:#0f172a}.bar button{font:inherit;font-weight:800;border:0;border-radius:10px;padding:9px 18px;cursor:pointer}
@media print{body{background:#fff}.bar{display:none}.page{margin:0}}</style></head><body>
${bar ? '<div class="bar"><button onclick="print()" style="background:#22c55e">\u{1F5A8} \u0637\u0628\u0627\u0639\u0629 / \u062D\u0641\u0638 PDF</button><button onclick="close()" style="background:#334155;color:#fff">\u0625\u063A\u0644\u0627\u0642</button></div>' : ""}
<div class="page">${draft ? '<div class="wm">DRAFT</div>' : ""}
<img class="hdr" src="${esc2(a.header)}" alt="">
<div class="ttl"><img src="${esc2(a.title)}" alt="\u0639\u0631\u0636 \u0633\u0639\u0631 QUOTATION"></div>
<div class="meta"><table>${tr("\u0631\u0642\u0645 \u0639\u0631\u0636 \u0627\u0644\u0633\u0639\u0631", esc2(q.number || "\u2014"), "quotation No")}${tr(esc2(q.staff?.title || "\u0623\u062E\u0635\u0627\u0626\u064A \u0627\u0644\u0645\u0628\u064A\u0639\u0627\u062A"), esc2(q.staff?.name || ""), esc2(q.staff?.titleEn || "Sales man"))}</table>
<table>${tr("\u062A\u0627\u0631\u064A\u062E \u0627\u0644\u0627\u0635\u062F\u0627\u0631", dmy(q.issueDate), "Issue Date")}${tr("\u0635\u0627\u0644\u062D \u062D\u062A\u0649", dmy(q.validTill), "Valid till")}${tr("\u062D\u0627\u0644\u0629 \u0627\u0644\u0639\u0631\u0636", st[1], "QTN Status")}</table></div>
${c.note && !/draft/i.test(c.note) ? `<div class="dn">${esc2(c.note)}</div>` : '<div class="dn"></div>'}
${q.intro ? `<div class="intro">${br(q.intro)}</div>` : ""}
<table class="cd"><tr><td class="hd" colspan="3">\u0628\u064A\u0627\u0646\u0627\u062A \u0627\u0644\u0639\u0645\u064A\u0644 <span style="direction:ltr">Customer Details</span></td></tr>
${tr("\u0627\u0633\u0645 \u0627\u0644\u0639\u0645\u064A\u0644", esc2(cl.name), "Name").replace(/<td class="k">/, '<td class="k">')}
${cl.responsible ? tr("\u0627\u0644\u0634\u062E\u0635 \u0627\u0644\u0645\u0633\u0624\u0648\u0644", esc2(cl.responsible), "Responsible Person") : ""}
${tr("\u0627\u0644\u062C\u0648\u0627\u0644", esc2(cl.phone), ".Mobile No")}
${cl.vatNo ? tr("\u0627\u0644\u0631\u0642\u0645 \u0627\u0644\u0636\u0631\u064A\u0628\u064A", esc2(cl.vatNo), "VAT No") : ""}${cl.crNo ? tr("\u0627\u0644\u0633\u062C\u0644 \u0627\u0644\u062A\u062C\u0627\u0631\u064A", esc2(cl.crNo), "CR No") : ""}${addr ? tr("\u0627\u0644\u0639\u0646\u0648\u0627\u0646", esc2(addr), "Address") : ""}
${tr("\u0645\u0644\u0627\u062D\u0638\u0627\u062A", br(q.remark), "Remark")}</table>
${q.tax === false ? `<table class="it"><thead><tr><th>\u0631.\u062A<small>No</small></th><th>\u0627\u0633\u0645 \u0627\u0644\u0635\u0646\u0641<small>Item Name</small></th><th>${esc2(q.qtyLabel || "\u0627\u0644\u0643\u0645\u064A\u0629")}<small>Quantity</small></th><th>\u0627\u0644\u0633\u0639\u0631<small>Price</small></th><th>\u0627\u0644\u0625\u062C\u0645\u0627\u0644\u064A<small>Total</small></th></tr></thead>
<tbody>${(q.rows || []).map((r) => `<tr><td>${r.no}</td><td class="n">${esc2(r.name)}${r.specs ? `<div class="sp">${br(r.specs)}</div>` : ""}</td><td>${Number(r.qty).toFixed(1)}</td><td>${money(r.qty ? r.afterDiscount / r.qty : 0)}</td><td>${money(r.net)}</td></tr>`).join("")}</tbody></table>
<table class="tt"><tr><td>\u0627\u0644\u0627\u062C\u0645\u0627\u0644\u064A</td><td class="e">Total</td><td><b>${money(T.net)} \u0631.\u0633</b></td></tr></table>` : `<table class="it"><thead><tr><th>\u0631.\u062A<small>No</small></th><th>\u0627\u0633\u0645 \u0627\u0644\u0635\u0646\u0641<small>Item Name</small></th><th>${esc2(q.qtyLabel || "\u0627\u0644\u0643\u0645\u064A\u0629")}<small>Quantity</small></th><th>\u0627\u0644\u0633\u0639\u0631<small>Price</small></th><th>\u0627\u0644\u0636\u0631\u064A\u0628\u0629<small>Tax</small></th><th>\u0627\u0644\u0645\u062C\u0645\u0648\u0639 \u0634\u0627\u0645\u0644 \u0627\u0644\u0636\u0631\u064A\u0628\u0629<small>SubT.+VAT</small></th></tr></thead>
<tbody>${(q.rows || []).map((r) => `<tr><td>${r.no}</td><td class="n">${esc2(r.name)}${r.specs ? `<div class="sp">${br(r.specs)}</div>` : ""}</td><td>${Number(r.qty).toFixed(1)}</td><td>${money(r.qty ? r.afterDiscount / r.qty : 0)}</td><td>${money(r.vat)}</td><td>${money(r.net)}</td></tr>`).join("")}</tbody></table>
<table class="tt"><tr><td>\u0627\u0644\u0627\u062C\u0645\u0627\u0644\u064A \u0628\u062F\u0648\u0646 \u0627\u0644\u0636\u0631\u064A\u0628\u0629</td><td class="e">Total Excl.VAT</td><td>${money(T.afterDiscount)}</td></tr><tr><td>\u0627\u062C\u0645\u0627\u0644\u064A \u0627\u0644\u0636\u0631\u064A\u0628\u0629</td><td class="e">Total VAT</td><td>${money(T.vat)} \u0631.\u0633</td></tr><tr><td>\u0627\u062C\u0645\u0627\u0644\u064A \u0627\u0644\u0645\u0628\u0644\u063A \u0634\u0627\u0645\u0644 \u0627\u0644\u0636\u0631\u064A\u0628\u0629</td><td class="e">Total include tax</td><td><b>${money(T.net)} \u0631.\u0633</b></td></tr></table>`}
<div class="wd">${esc2(arAmount(T.net))}</div>
${terms ? `<div class="trm"><h3>\u0627\u0644\u0634\u0631\u0648\u0637 \u0648\u0627\u0644\u0627\u062D\u0643\u0627\u0645</h3><ul>${terms}</ul></div>` : ""}
${q.extraNote ? `<div class="xn">** ${br(q.extraNote)}</div>` : ""}
${q.showBanks !== false && (c.banks || []).length ? `<div class="bk"><b style="direction:rtl">\u0627\u0644\u062D\u0633\u0627\u0628\u0627\u062A \u0627\u0644\u0628\u0646\u0643\u064A\u0629:</b>${c.banks.map((b) => `<div>${esc2(b.bank)} : <b>IBAN - ${esc2(b.iban)}</b></div>`).join("")}</div>` : ""}
${q.stamped || q.signed ? `<div class="sg"><div class="p">${q.signed && a.signature ? `<img class="si" src="${esc2(a.signature)}" alt=""><br>` : ""}${esc2(q.staff?.name || "")}</div>${q.stamped ? `<img class="st" src="${esc2(a.stamp)}" alt="">` : ""}</div>` : ""}
<div class="ft">${a.textFooter ? `<div style="border-top:3px solid #dc2626;padding-top:6px;display:flex;justify-content:space-between;font-size:12px;font-weight:700"><span>\u{1F4DE} ${esc2((c.phones || []).join(" \u2014 "))}</span><span>${esc2(c.cityLine || "")}</span><span>${esc2(c.address || "")}</span></div>` : `<img src="${esc2(a.footer)}" alt="">`}</div></div></body></html>`;
}

// src/report.js
init_define_import_meta_env();
var esc3 = (s) => String(s ?? "").replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c]);
var inl = (s) => esc3(s).replace(/\*\*(.+?)\*\*/g, "<b>$1</b>").replace(/(^|[\s(])\*([^*\s][^*]*?)\*(?=[\s).,،:؛]|$)/g, "$1<b>$2</b>").replace(/\[([^\]]+)\]\((https?:\/\/[^\s)]+)\)/g, '<a href="$2">$1</a>').replace(/`([^`]+)`/g, "$1");
var pairs = (s) => s.split("|").slice(1).map((x) => {
  const i = x.lastIndexOf("=");
  return i < 0 ? null : [x.slice(0, i).trim(), x.slice(i + 1).trim()];
}).filter(Boolean);
var num = (v) => parseFloat(String(v).replace(/[٠-٩]/g, (d) => "\u0660\u0661\u0662\u0663\u0664\u0665\u0666\u0667\u0668\u0669".indexOf(d)).replace(/[^\d.-]/g, "")) || 0;
var cells = (l) => l.trim().replace(/^\||\|$/g, "").split("|").map((x) => x.trim());
function blocks(md) {
  const L = String(md || "").replace(/\r/g, "").split("\n");
  let o = "", i = 0;
  while (i < L.length) {
    const l = L[i].trim();
    if (!l) {
      i++;
      continue;
    }
    let m;
    if (/^\[kpi\]/i.test(l)) {
      const P = pairs("|" + l.slice(5));
      o += `<div class="kpi">${P.map(([k, v]) => `<div><b>${inl(v)}</b><span>${inl(k)}</span></div>`).join("")}</div>`;
      i++;
      continue;
    }
    if (/^\[chart\]/i.test(l)) {
      const t = l.slice(7).split("|")[0].trim(), P = pairs(l), mx = Math.max(1, ...P.map((p2) => num(p2[1])));
      o += `<div class="ch"><h3>${inl(t)}</h3>${P.map(([k, v]) => `<div class="br"><span class="bl">${inl(k)}</span><span class="bt"><i style="width:${Math.max(1, Math.round(num(v) / mx * 100))}%"></i></span><span class="bv">${inl(v)}</span></div>`).join("")}</div>`;
      i++;
      continue;
    }
    if (/^[-*_]{3,}$/.test(l)) {
      o += "<hr>";
      i++;
      continue;
    }
    if (m = l.match(/^(#{1,4})\s+(.*)$/)) {
      const n = m[1].length > 2 ? 3 : 2;
      o += `<h${n}>${inl(m[2])}</h${n}>`;
      i++;
      continue;
    }
    if (l.startsWith("|") && /^\|?[\s:|-]+\|?$/.test((L[i + 1] || "").trim()) && (L[i + 1] || "").includes("-")) {
      const H = cells(l);
      i += 2;
      let r = "";
      while (i < L.length && L[i].trim().startsWith("|")) {
        const c = cells(L[i]);
        r += `<tr>${H.map((_, k) => `<td>${inl(c[k] ?? "")}</td>`).join("")}</tr>`;
        i++;
      }
      o += `<table><thead><tr>${H.map((h) => `<th>${inl(h)}</th>`).join("")}</tr></thead><tbody>${r}</tbody></table>`;
      continue;
    }
    if (/^>\s?/.test(l)) {
      let q = [];
      while (i < L.length && /^>\s?/.test(L[i].trim())) q.push(inl(L[i++].trim().replace(/^>\s?/, "")));
      o += `<div class="nt">${q.join("<br>")}</div>`;
      continue;
    }
    const li = /^\s*(?:[-•*]|\d+[.)-])\s+/;
    if (li.test(L[i])) {
      const ol = /^\s*\d/.test(L[i]);
      let r = "";
      while (i < L.length && li.test(L[i])) r += `<li>${inl(L[i++].replace(li, ""))}</li>`;
      o += ol ? `<ol>${r}</ol>` : `<ul>${r}</ul>`;
      continue;
    }
    const p = [];
    while (i < L.length && L[i].trim() && !/^(#{1,4}\s|\||>|\[(kpi|chart)\]|[-*_]{3,}$)/i.test(L[i].trim()) && !li.test(L[i])) p.push(inl(L[i++].trim()));
    if (!p.length) {
      p.push(inl(L[i++].trim()));
    }
    o += `<p>${p.join("<br>")}</p>`;
  }
  return o;
}
function reportHtml(d) {
  const logo = /^https:\/\/oxygen11\.com\//.test(d.logo || "") ? d.logo : "";
  return `<!doctype html><html dir="rtl" lang="ar"><head><meta charset="utf-8"><title>${esc3(d.title)}</title><style>
*{box-sizing:border-box}body{margin:0;font-family:Tajawal,'Noto Sans Arabic','Noto Naskh Arabic',sans-serif;color:#1a2233;font-size:13px;line-height:1.75;-webkit-print-color-adjust:exact;print-color-adjust:exact}
.top{display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid #d0202e;padding-bottom:4mm;margin-bottom:6mm}.top img{height:17mm}.top div{text-align:right}.top h1{margin:0;font-size:22px;line-height:1.35;font-weight:800;color:#0b2347}.top small{color:#5b6577;font-size:12px}
h2{font-size:16.5px;font-weight:800;color:#0b2347;margin:6mm 0 2mm;break-after:avoid}h3{font-size:14px;font-weight:700;margin:4mm 0 1.5mm;break-after:avoid}p{margin:0 0 2.5mm}ul,ol{margin:0 0 3mm;padding:0 6mm 0 0}li{margin:.8mm 0}a{color:#1557b0;text-decoration:none}hr{border:0;border-top:1px solid #d9dee7;margin:5mm 0}
table{width:100%;border-collapse:collapse;margin:2mm 0 4mm;font-size:12px}th{background:#0b2347;color:#fff;font-weight:700;padding:2mm;text-align:right}td{border-bottom:1px solid #d9dee7;padding:1.8mm 2mm;vertical-align:top}tr{break-inside:avoid}tbody tr:nth-child(even) td{background:#f5f7fa}thead{display:table-header-group}
.kpi{display:flex;gap:3mm;margin:0 0 5mm;flex-wrap:wrap}.kpi div{flex:1;min-width:34mm;background:#f1f5fb;border-radius:3mm;padding:3mm 4mm}.kpi b{display:block;font-size:20px;line-height:1.3;color:#0b2347}.kpi span{color:#5b6577;font-size:12px}
.ch{break-inside:avoid;margin:2mm 0 5mm}.br{display:flex;align-items:center;gap:3mm;margin:1.3mm 0}.bl{width:45mm;flex:none}.bt{flex:1;background:#eef1f6;height:5mm;border-radius:1.5mm}.bt i{display:block;height:100%;background:#1557b0;border-radius:1.5mm}.bv{width:22mm;flex:none;font-weight:700}
.nt{background:#fff6e6;border-radius:2mm;padding:3mm 4mm;margin:2mm 0 4mm}</style></head><body><div class="top"><div><h1>${esc3(d.title)}</h1><small>${esc3(d.sub || "")}</small></div>${logo ? `<img src="${esc3(logo)}" alt="">` : ""}</div>${blocks(d.body)}</body></html>`;
}

// src/fonts.js
init_define_import_meta_env();
var FONTS = "<style>@font-face{font-family:Tajawal;font-weight:400;src:url(data:font/woff2;base64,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) format('woff2');unicode-range:U+0600-06FF,U+0750-077F,U+0870-088E,U+0890-0891,U+0897-08E1,U+08E3-08FF,U+200C-200E,U+2010-2011,U+204F,U+2E41,U+FB50-FDFF,U+FE70-FE74,U+FE76-FEFC}@font-face{font-family:Tajawal;font-weight:400;src:url(data:font/woff2;base64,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) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+2000-206F,U+20AC,U+2122,U+2212}@font-face{font-family:Tajawal;font-weight:500;src:url(data:font/woff2;base64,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) format('woff2');unicode-range:U+0600-06FF,U+0750-077F,U+0870-088E,U+0890-0891,U+0897-08E1,U+08E3-08FF,U+200C-200E,U+2010-2011,U+204F,U+2E41,U+FB50-FDFF,U+FE70-FE74,U+FE76-FEFC}@font-face{font-family:Tajawal;font-weight:500;src:url(data:font/woff2;base64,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) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+2000-206F,U+20AC,U+2122,U+2212}@font-face{font-family:Tajawal;font-weight:700;src:url(data:font/woff2;base64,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) format('woff2');unicode-range:U+0600-06FF,U+0750-077F,U+0870-088E,U+0890-0891,U+0897-08E1,U+08E3-08FF,U+200C-200E,U+2010-2011,U+204F,U+2E41,U+FB50-FDFF,U+FE70-FE74,U+FE76-FEFC}@font-face{font-family:Tajawal;font-weight:700;src:url(data:font/woff2;base64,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) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+2000-206F,U+20AC,U+2122,U+2212}@font-face{font-family:Tajawal;font-weight:800;src:url(data:font/woff2;base64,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) format('woff2');unicode-range:U+0600-06FF,U+0750-077F,U+0870-088E,U+0890-0891,U+0897-08E1,U+08E3-08FF,U+200C-200E,U+2010-2011,U+204F,U+2E41,U+FB50-FDFF,U+FE70-FE74,U+FE76-FEFC}@font-face{font-family:Tajawal;font-weight:800;src:url(data:font/woff2;base64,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) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+2000-206F,U+20AC,U+2122,U+2212}</style>";

// src/server.js
globalThis.location = { href: "https://oxygen11.com/" };
var { chromium } = createRequire(process.cwd() + "/")("playwright");
var PUB = crypto.createPublicKey(Buffer.from(process.env.PUB || "", "base64").toString());
var PORT = +(process.env.PORT || 8790);
var OK = [/^https:\/\/([a-z0-9-]+\.)?oxygen11\.com\/[^?]*\.(png|jpe?g|webp|svg|gif)(\?|$)/i];
var seen = /* @__PURE__ */ new Map();
var chain = Promise.resolve();
var wait = 0;
async function html(b) {
  if (b.kind === "invoice") return invoiceHtml(b.doc, await invoiceAssets(b.doc), { bar: false });
  if (b.kind === "quote") return quoteHtml(b.doc, quoteAssets(b.doc), { bar: false });
  if (b.kind === "report") return reportHtml(b.doc);
  throw new Error("kind");
}
async function pdf(b) {
  const h = (await html(b)).replace("</head>", () => FONTS + "</head>"), br2 = await chromium.launch({ args: ["--no-sandbox", "--disable-dev-shm-usage", "--disable-gpu"], executablePath: process.env.CHROME || void 0 });
  try {
    const cx = await br2.newContext({ javaScriptEnabled: false, viewport: { width: 794, height: 1123 } }), p = await cx.newPage();
    await p.route("**/*", (r) => {
      const u = r.request().url();
      return u.startsWith("data:") || OK.some((x) => x.test(u)) ? r.continue() : r.abort();
    });
    await p.setContent(h, { waitUntil: "load", timeout: 25e3 }).catch((e) => {
      if (!/Timeout/i.test(e.message)) throw e;
    });
    await p.waitForTimeout(250);
    if (b.kind === "report") return await p.pdf({ format: "A4", printBackground: true, margin: { top: "13mm", bottom: "15mm", left: "13mm", right: "13mm" }, displayHeaderFooter: true, headerTemplate: "<i></i>", footerTemplate: '<div style="font-size:8px;width:100%;text-align:center;color:#777"><span class="pageNumber"></span> / <span class="totalPages"></span></div>' });
    return await p.pdf({ preferCSSPageSize: true, printBackground: true });
  } finally {
    await br2.close().catch(() => {
    });
  }
}
var say = (r, c, j) => {
  r.writeHead(c, { "content-type": "application/json" });
  r.end(JSON.stringify(j));
};
http.createServer((q, r) => {
  const u = (q.url || "").split("?")[0];
  if (q.method === "GET" && u === "/pdf/health") return say(r, 200, { ok: true, wait });
  if (q.method !== "POST" || u !== "/pdf/make") return say(r, 404, { ok: false, error: "not_found" });
  const c = [];
  let n = 0;
  q.on("data", (d) => {
    n += d.length;
    if (n > 2e6) {
      say(r, 413, { ok: false, error: "big" });
      q.destroy();
    } else c.push(d);
  });
  q.on("end", () => {
    if (n > 2e6) return;
    const raw = Buffer.concat(c), sig = String(q.headers["x-mq-sig"] || "");
    let b, good = false;
    try {
      good = crypto.verify("sha256", raw, PUB, Buffer.from(sig, "base64"));
      b = JSON.parse(raw.toString());
    } catch {
      good = false;
    }
    const now = Date.now();
    for (const [k, t] of seen) if (now - t > 3e5) seen.delete(k);
    if (!good || Math.abs(now / 1e3 - +b.ts) > 120 || seen.has(sig)) return say(r, 403, { ok: false, error: "forbidden" });
    seen.set(sig, now);
    if (wait >= 4) return say(r, 429, { ok: false, error: "busy" });
    wait++;
    chain = chain.then(async () => {
      const t = Date.now();
      try {
        const f = await pdf(b);
        r.writeHead(200, { "content-type": "application/pdf", "content-length": f.length });
        r.end(f);
        console.log((/* @__PURE__ */ new Date()).toISOString(), b.kind, f.length, Date.now() - t + "ms");
      } catch (e) {
        console.log("ERR", b.kind, String(e.message).slice(0, 300));
        say(r, 500, { ok: false, error: "render" });
      } finally {
        wait--;
      }
    });
  });
}).listen(PORT, () => console.log("pdf on " + PORT));
