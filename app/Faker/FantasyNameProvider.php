<?php

namespace App\Faker;

use Faker\Provider\Base;

class FantasyNameProvider extends Base
{
    protected static $firstNames = [
        // Inspired by Sci-Fi, Cyberpunk, Fantasy
        'Alpha', 'Nebula', 'Starkiller', 'Starblade', 'Omicron', 'Cosmos', 'Cyberius', 'Zentron',
        'Nebulon', 'Starlord', 'Hyperion', 'Phoenix', 'Sentinel', 'Echo', 'Nexus', 'Rigel', 'Aurora',
        'Solaris', 'Vortex', 'Quasar', 'Lunarion', 'Nova', 'Astra', 'Valhalla', 'Galactix', 'Prometheus',
        'Cyberhawk', 'Viper', 'Onyx', 'Oculus', 'Infinity', 'Zenith', 'Aeon', 'Astro', 'Quantum',
        'Helios', 'Kepler', 'Cassini', 'Droidus', 'Solarflare', 'Astralis', 'Neutron', 'Orion', 'Tesla',
        'Halcyon', 'NovaPrime', 'Vega', 'Lyra', 'Pandora', 'Jupiter', 'Spartan', 'Archon', 'Frostbane',
        'Astral', 'Nyx', 'Zypher', 'Aurion', 'Yggdrasil', 'Chronos', 'Eldar', 'Titan', 'Leviathan', 'Drake',
        'Basilisk', 'Aether', 'Hydra', 'Zephyr', 'Argon', 'Seraphim', 'Stygian', 'Cosmox', 'Graviton',
        'Horizon', 'Cybernaut', 'QuantumFlux', 'ZenithPrime', 'Exosolar', 'Stardust', 'BladeRunner',
        'Oblivion', 'Astoria', 'Cybernova', 'Omega', 'Enigma', 'Vigilant', 'Andromeda', 'Nebulax',
        'Phantom', 'Specter', 'Fury', 'Aurora Prime', 'Mechatron', 'Orbitalis', 'Lunaris', 'NeuralX',
        'Cortex', 'AsteroidX', 'Terraformer', 'Exodus', 'Voidwalker', 'Starstorm', 'Ragnarok', 'Venatrix',
        'Eidolon', 'Skyblade', 'Neos', 'Iridium', 'NovaStar', 'Vesper', 'Rogue', 'HorizonX', 'Starlight',
        'CelestialGuard', 'Ender', 'Trinity', 'Valerian', 'Lucian', 'Juno', 'Cassiopeia', 'Nebular', 'Tiberius',
        'Merlin', 'Revan', 'Gideon', 'Lorian', 'Atlas', 'Zora', 'Vespera', 'Lynx', 'Thorne', 'Elysium',
        'Raze', 'Saren', 'Nyxus', 'Obsidian', 'Dax', 'Bryn', 'Excalibur', 'Oberon', 'Astraeus', 'Spectra',
        'Novae', 'Ignis', 'Eris', 'Zephyra', 'Astrid', 'Solara', 'Riven', 'Zara', 'Aurelian', 'Tycho',
        'Rogue', 'Jax', 'Kryos', 'Lance', 'Zaphod', 'Valis', 'Xerxes', 'Odyssey', 'Novaeon', 'Talos', 'Elara',
        'Raziel', 'Axion', 'Nyssa', 'Icarus', 'Syrus', 'Thalia', 'Kael', 'Caden', 'Raiden', 'Xanthos',
        'Zyra', 'Morgana', 'Velora', 'Sable', 'Astroius', 'Cassian', 'Cyrus', 'Nymeria', 'Varian', 'Rho',
        'Cerberus', 'Gryphon', 'Arcadia', 'Thanatos', 'Zephyrion', 'Liora', 'Kaida', 'Rex', 'Aurum',
        'Ignatius', 'Talon', 'Bane', 'Kallista', 'Xara', 'Boreas', 'Seren', 'Ionis', 'Oberion', 'Velkan',
        'Phaedra', 'Helion', 'Azura', 'Lycan', 'VegaPrime', 'Titanis', 'Crusader', 'Rael', 'Astara', 'Havoc',
        'Pulsar', 'Ankh', 'Peregrine', 'Zaltor', 'Zephon', 'Celestria', 'Nexis', 'Seraphis', 'Mistral', 'Ashura',
        'Vael', 'Velora', 'Zaran', 'Ignia', 'Noctis', 'Ryder', 'Sable', 'Ryker', 'Taron', 'Valda', 'Xyra',
        'Orionis', 'Cryos', 'Zenara', 'Vulcan', 'Tempest', 'Quorra', 'Axel', 'Kyros', 'Triton', 'Reaper',
        'Corvus', 'Thorne', 'Astrel', 'Myst', 'Solix', 'Stellar', 'Sirius', 'Falcon', 'Zerek', 'Calypso',
        'Brion', 'Lyric', 'Freyja', 'Galen', 'Ivor', 'Elion', 'Nox', 'Rune', 'Quorra', 'Kyra', 'Lyra', 'Vesperon', 'Kira',
        'Vlad', 'Sava', 'Djo', 'Alex', 'Mando', 'Andrey', 'Gerasimos', 'Chuck', 'David', 'Nick', 'Philipo', 'Tom', 'Roberto', 'Masha',
        'Zarre', 'Yvan', 'Lazarux'
    ];

    protected static $lastNames = [
        'Starbreaker', 'Lightbringer', 'Voidstrider', 'Starseeker', 'Skyguard', 'NovaForge', 'Quantum',
        'Darkmatter', 'Cyberlord', 'Vortex', 'Bladewind', 'Solarflare', 'Voidblade', 'Stardust', 'Shadowhawk',
        'Etherion', 'Astrophage', 'Infinity', 'Oblivion', 'Skywatcher', 'Helion', 'Celestia', 'Stormbringer',
        'Shadowstalker', 'Drakeborn', 'Starforge', 'Neuralis', 'Darkspire', 'Galactic', 'Riftwalker', 'Cryosaber',
        'Solarion', 'Velociraptor', 'Vigilance', 'Astroflux', 'Nyquist', 'Chronos', 'Nebulon', 'Ionblade',
        'Hyperflux', 'Andromedon', 'Cyberforge', 'Skywhisper', 'Astralwing', 'Nebulight', 'QuantumEdge',
        'Halcyon', 'Cyberstorm', 'Riftblade', 'IonCore', 'Radiant', 'Zenith', 'Astralis', 'Singularity',
        'Valiant', 'Skyshadow', 'Luminary', 'Aetherial', 'Pulsar', 'Viperclaw', 'Orionis', 'Darknova', 'Excalibur',
        'Starhunter', 'Nebulacore', 'Vortexrunner', 'Dreadspire', 'Starwalker', 'Shadowspire', 'Oblivionflame',
        'Drakelord', 'Solarflare', 'Pheonixstrike', 'Vortexreaper', 'Aetherwind', 'Rogueblade', 'Thundersong',
        'Skybreaker', 'Nightstalker', 'Hellfire', 'Starlance', 'Ironblade', 'Ravenwind', 'Inferno', 'Netherborn',
        'Shadowveil', 'Skyfall', 'Eclipseheart', 'Wyrmscar', 'Ionveil', 'Stormshield', 'Stardust', 'Chronoshade',
        'Starborn', 'Cryoweaver', 'Dragonrage', 'Thunderscythe', 'Wyrmstrike', 'Celestialveil', 'Soulspire',
        'Ravenshadow', 'Havocwing', 'Etherstorm', 'Voidspire', 'Astralbreaker', 'Dreadwake', 'Astralstorm',
        'Obsidianwing', 'Starcry', 'Voidstorm', 'Pheonixflare', 'Hellbringer', 'Ionwave', 'Nightsorrow', 'Cryoshard',
        'Soulreaver', 'Netherblade', 'Dragonsong', 'Moonshard', 'Skyripper', 'Frostburn', 'Eldershade', 'Tempestrider',
        'Starknight', 'Frostspire', 'Wyrmblaze', 'Nightwhisper', 'Celestialfire', 'Viperwing', 'Thunderwhisper',
        'Skyclaw', 'Astralconqueror', 'Cryoscepter', 'Moonveil', 'Starbane', 'Ironflame', 'Vortexflare', 'Riftflame',
        'Stormrider', 'Neuralcore', 'Starfang', 'Pheonixwing', 'Thundervoid', 'Galactica', 'Ironveil', 'Cryoshade',
        'Solarclaw', 'Oblivionheart', 'Astralstrike', 'Hellshadow', 'Dragonveil', 'Nightblaze', 'Cryosong', 'Starflare',
        'Stardancer', 'Hellstrike', 'Vortexveil', 'Aetherflare', 'Cryoblade', 'Soulstorm', 'Nexius', 'Ironshard', 'Obsidianveil'
    ];

    public function apexName()
    {
        $firstName = static::randomElement(static::$firstNames);
        $lastName = static::randomElement(static::$lastNames);

        return "$firstName $lastName";
    }
}
