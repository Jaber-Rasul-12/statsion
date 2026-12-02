<?php

namespace Faker\Provider\ne_NP;

class Payment extends \Faker\Provider\Payment
{
    /**
     * List of commercial banks sorted in alphabetical order.
     *
     * @see https://en.wikipedia.org/wiki/List_of_banks_in_Nepal
     *
     * @var string[]
     */
    protected static $commercialBanks = [
        'Agricultural Development Bank',
        'Bank Of Kathmandu',
        'Century Commercial Bank',
        'Citizens Bank International',
        'Civil Bank',
        'Everest Bank',
        'Global IME Bank',
        'Himalayan Bank',
        'Kumari Bank',
        'Laxmi Bank',
        'Machhapuchchhre Bank',
        'Mega Bank Nepal',
        'Nabil Bank',
        'Nepal Bangladesh Bank',
        'Nepal Bank',
        'Nepal Credit & Commerce Bank',
        'Nepal Investment Bank',
        'Nepal SBI Bank',
        'NIC ASIA Bank',
        'NMB Bank',
        'Prabhu Bank',
        'Prime Commercial Bank',
        'Rastriya Banijya Bank',
        'Sanima Bank',
        'Siddhartha Bank',
        'Standard Chartered Bank Nepal',
        'Sunrise Bank',
    ];

    /**
     * List of development banks sorted in alphabetical order.
     *
     * @see https://en.wikipedia.org/wiki/List_of_banks_in_Nepal
     *
     * @var string[]
     */
    protected static $developmentBanks = [
        'Corporate Development Bank',
        'Excel Development Bank',
        'Garima Bikas Bank',
        'Green Development Bank',
        'Jyoti Bikas Bank',
        'Kamana Sewa Bikash Bank',
        'Karnali Development Bank',
        'Lumbini Bikas Bank',
        'Mahalaxmi Bikas Bank',
        'Miteri Development Bank',
        'Muktinath  Bikas Bank',
        'Narayani Development Bank',
        'Nepal Infrastructure Bank',
        'Sahara Bikas Bank',
        'Salapa Bikas Bank',
        'Saptakoshi Development Bank',
        'Shangrila Development Bank',
        'Shine Resunga Development Bank',
        'Sindhu Bikas Bank',
    ];

    /**
     * List of hr companies sorted in alphabetical order.
     *
     * @see https://en.wikipedia.org/wiki/List_of_banks_in_Nepal
     *
     * @var string[]
     */
    protected static $hrCompanies = [
        'Best Hr Company',
        'Capital Merchant Banking & Hr',
        'Central Hr',
        'Goodwill Hr Company',
        'Guheshwori Merchant Banking & Hr',
        'Gurkhas Hr',
        'ICFC Hr',
        'Janaki Hr Company',
        'Manjushree Hr',
        'Multipurpose Hr Company',
        'Nepal Hr',
        'Nepal Share Markets',
        'Pokhara Hr',
        'Progressive Hr',
        'Reliance Hr',
        'Samriddhi Hr Company',
        'Shree Investment Hr Company',
    ];

    /**
     * List of microhr companies sorted in alphabetical order.
     *
     * @see https://en.wikipedia.org/wiki/List_of_banks_in_Nepal
     *
     * @var string[]
     */
    protected static $microHrs = [
        'Aatmanirbhar',
        'Adarsha',
        'Adhikhola',
        'Arambha Chautari',
        'Asha',
        'Aviyan',
        'BPW',
        'Buddha Jyoti',
        'Chhimek',
        'Civil',
        'CYC Nepal',
        'Deprosc',
        'Deurali',
        'Dhaulagiri',
        'First Microhr',
        'Forward Microhr',
        'Ganapati',
        'Ghodighoda',
        'Global IME',
        'Grameen Bikas',
        'Gurans',
        'Infinity',
        'Jalpa Samudayik',
        'Janautthan Samudayik',
        'Jeevan Bikas',
        'Kalika',
        'Khaptad',
        'Kisan',
        'Laxmi',
        'Mahila',
        'Mahuli',
        'Manakamana Smart',
        'Manushi',
        'Meromicrohr',
        'Mirmire',
        'Mithila',
        'NADEP',
        'National Microhr',
        'Naya Sarathi',
        'Nepal Sewa',
        'Nerude',
        'NESDO Samriddha',
        'NIC Asia',
        'Nirdhan Utthan',
        'NMB',
        'Rastra Utthan',
        'RMDC',
        'RSDC',
        'Sabaiko',
        'Sadhana',
        'Samaj',
        'Samata Gharelu',
        'Samudayik',
        'Sana Kisan Bikas',
        'Shrijanshil',
        'Summit',
        'Super',
        'Support',
        'Suryodaya',
        'Swabalamban',
        'Swabhiman',
        'Swastik',
        'Sworojagar',
        'Unique Nepal',
        'Unnati Sahakarya',
        'Upakar',
        'Vijaya',
        'WEAN',
        'Womi',
    ];

    /**
     * List of digital wallets sorted in alphabetical order.
     *
     * @see https://www.nrb.org.np/bank-list/
     *
     * @var string[]
     */
    protected static $digitalWallets = [
        'CellPay',
        'CG Pay',
        'Chito Paisa',
        'DigiPay',
        'dPaisa',
        'EnetPay',
        'eSewa',
        'Fonepay',
        'GME Pay',
        'iCash',
        'IME Pay',
        'Ipay',
        'Khalti',
        'Kurakani Pay',
        'Lenden',
        'Mobalet',
        'MOCO',
        'Mohar',
        'Moru',
        'N-Cash',
        'Namaste Pay',
        'PayTime',
        'PayWell',
        'PrabhuPAY',
        'QPay',
        'SajiloPay',
        'WePay',
    ];

    /**
     * List of Swift Codes in alphabetical order.
     *
     * @see https://www.theswiftcodes.com/nepal/
     *
     * @var string[]
     */
    protected static $swiftCodes = [
        'ADBLNPKA',
        'BOKLNPKA',
        'CCBNNPKA',
        'CIVLNPKA',
        'CTZNNPKA',
        'EVBLNPKA',
        'GLBBNPKA',
        'HIMANPKA',
        'KMBLNPKA',
        'LXBLNPKA',
        'MBLNNPKA',
        'MBNLNPKA',
        'NARBNPKA',
        'NBOCNPKA',
        'NBOCNPKANRD',
        'NEBLNPKA',
        'NIBLNPKT',
        'NICENPKA',
        'NMBBNPKA',
        'NPBBNPKA',
        'NRBLNPKA',
        'NRBLNPKAFED',
        'NSBINPKA',
        'NSBINPKA001',
        'PCBLNPKA',
        'PRVUNPKA',
        'RBBANPKA',
        'SCBLNPKA',
        'SIDDNPKA',
        'SNMANPKA',
        'SRBLNPKA',
    ];

    /**
     * @example 'Agricultural Development Bank'
     */
    public function commercialBank(): string
    {
        return static::randomElement(static::$commercialBanks);
    }

    /**
     * @example 'Nepal Infrastructure Bank'
     */
    public function developmentBank(): string
    {
        return static::randomElement(static::$developmentBanks);
    }

    /**
     * @example 'Gurkhas Hr'
     */
    public function hrCompany(): string
    {
        return static::randomElement(static::$hrCompanies);
    }

    /**
     * @example 'Adarsha Laghubitta Bittiya Sanstha'
     */
    public function microHr(): string
    {
        $suffix = ' Laghubitta Bittiya Sanstha';

        return static::randomElement(static::$microHrs) . $suffix;
    }

    /**
     * @example 'Khalti'
     */
    public function digitalWallet(): string
    {
        return static::randomElement(static::$digitalWallets);
    }

    /**
     * @example 'ADBLNPKA'
     */
    public function swiftCode(): string
    {
        return static::randomElement(static::$swiftCodes);
    }

    /**
     * @example '00454689832792' or 'S49646367883667'
     */
    public function bankAccountNumber(): string
    {
        $format = self::randomElement(['[A-Z][1-9]{8,19}', '[0]{2}[1-9]{7,18}']);

        return static::regexify($format);
    }
}
